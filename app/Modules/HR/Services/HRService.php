<?php

namespace App\Modules\HR\Services;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\Term;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Attendance\Models\StaffAttendance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Result;
use App\Modules\HR\Models\Appraisal;
use App\Modules\HR\Models\JobApplication;
use App\Modules\HR\Models\JobPosting;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Models\PayrollAudit;
use App\Modules\HR\Models\StaffProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class HRService
{
    public const DEFAULT_PAYROLL_RATES = [
        'housing_pct' => 20,
        'transport_pct' => 10,
        'medical_pct' => 5,
        'tax_pct' => 7,
        'pension_pct' => 8,
    ];

    public function __construct(
        protected TenantContext $tenantContext,
        protected PayslipService $payslipService,
        protected AcademicsService $academicsService,
    ) {}

    /**
     * Create a staff profile, generate unique STF-{YEAR}-{RANDOM4} per school,
     * and assign the corresponding Spatie role scoped to the school team.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStaffProfile(int $userId, array $data): StaffProfile
    {
        /** @var User $user */
        $user = User::query()->withoutSchoolScope()->findOrFail($userId);
        $schoolId = (int) ($data['school_id'] ?? $user->school_id ?? $this->tenantContext->getSchoolId());

        return DB::transaction(function () use ($user, $schoolId, $data): StaffProfile {
            $position = (string) ($data['position'] ?? 'Staff');

            $profile = StaffProfile::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'user_id' => $user->getKey(),
                'staff_no' => $data['staff_no'] ?? $this->generateUniqueStaffNo($schoolId),
                'department' => $data['department'] ?? 'Academic',
                'position' => $position,
                'qualification' => $data['qualification'] ?? null,
                'employment_type' => $data['employment_type'] ?? 'full_time',
                'date_joined' => $data['date_joined'] ?? now()->toDateString(),
                'basic_salary_kobo' => (int) ($data['basic_salary_kobo'] ?? 0),
                'bank_name' => $data['bank_name'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'account_name' => $data['account_name'] ?? $user->name,
                'pension_pfa' => $data['pension_pfa'] ?? null,
                'tax_id' => $data['tax_id'] ?? null,
                'documents' => $data['documents'] ?? [],
                'status' => $data['status'] ?? 'active',
            ]);

            $roleName = match (strtolower(trim($position))) {
                'teacher' => 'teacher',
                'hod' => 'hod',
                'principal' => 'principal',
                'bursar' => 'bursar',
                'hr', 'hr manager' => 'hr',
                default => 'staff',
            };

            $this->tenantContext->runFor($schoolId, function () use ($user, $schoolId, $roleName): void {
                Role::query()->firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'school_id' => $schoolId,
                ]);

                if (! $user->hasRole($roleName)) {
                    $user->assignRole($roleName);
                }
            });

            return $profile->refresh();
        });
    }

    /**
     * Update staff basic salary (integer kobo) and log an immutable PayrollAudit record.
     */
    public function updateSalary(
        int $userId,
        int $newBasicKobo,
        User $changedBy,
        string $reason = 'Salary adjustment',
    ): StaffProfile {
        if ($newBasicKobo < 0) {
            throw ValidationException::withMessages([
                'basic_salary_kobo' => ['Basic salary cannot be negative.'],
            ]);
        }

        return DB::transaction(function () use ($userId, $newBasicKobo, $changedBy, $reason): StaffProfile {
            /** @var StaffProfile $profile */
            $profile = StaffProfile::query()
                ->withoutSchoolScope()
                ->where('user_id', $userId)
                ->firstOrFail();

            $oldSalary = (int) $profile->basic_salary_kobo;

            $profile->update([
                'basic_salary_kobo' => $newBasicKobo,
            ]);

            PayrollAudit::query()->forSchool($profile->school_id)->create([
                'school_id' => $profile->school_id,
                'user_id' => $userId,
                'old_salary' => $oldSalary,
                'new_salary' => $newBasicKobo,
                'changed_by' => $changedBy->getKey(),
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $profile->refresh();
        });
    }

    /**
     * Compute gross and net pay in pure integer kobo.
     *
     * @return array{gross_kobo: int, net_kobo: int}
     */
    public function calculateNetPay(int $basicKobo, int $allowancesKobo, int $deductionsKobo): array
    {
        $gross = $basicKobo + $allowancesKobo;
        $net = max(0, $gross - $deductionsKobo);

        return [
            'gross_kobo' => $gross,
            'net_kobo' => $net,
        ];
    }

    /**
     * Generate draft payrolls for all active staff in a school for a YYYY-MM month.
     * Skips staff who already have a payroll for that month (no duplicates).
     *
     * @param  array<string, int>  $rates
     */
    public function generatePayrollForMonth(string $month, int $schoolId, array $rates = []): int
    {
        $cfg = array_merge(self::DEFAULT_PAYROLL_RATES, $rates);

        $profiles = StaffProfile::query()
            ->forSchool($schoolId)
            ->where('status', 'active')
            ->get();

        $created = 0;

        DB::transaction(function () use ($profiles, $schoolId, $month, $cfg, &$created): void {
            foreach ($profiles as $profile) {
                $exists = Payroll::query()
                    ->forSchool($schoolId)
                    ->where('user_id', $profile->user_id)
                    ->where('month', $month)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $basic = (int) $profile->basic_salary_kobo;
                $housing = intdiv($basic * $cfg['housing_pct'], 100);
                $transport = intdiv($basic * $cfg['transport_pct'], 100);
                $medical = intdiv($basic * $cfg['medical_pct'], 100);
                $allowances = $housing + $transport + $medical;

                $gross = $basic + $allowances;
                $tax = intdiv($gross * $cfg['tax_pct'], 100);
                $pension = intdiv($basic * $cfg['pension_pct'], 100);
                $deductions = $tax + $pension;

                $calc = $this->calculateNetPay($basic, $allowances, $deductions);

                Payroll::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'user_id' => $profile->user_id,
                    'month' => $month,
                    'basic_salary_kobo' => $basic,
                    'allowances_kobo' => $allowances,
                    'allowances_breakdown' => [
                        'Housing' => $housing,
                        'Transport' => $transport,
                        'Medical' => $medical,
                    ],
                    'deductions_kobo' => $deductions,
                    'deductions_breakdown' => [
                        'Tax' => $tax,
                        'Pension' => $pension,
                    ],
                    'gross_kobo' => $calc['gross_kobo'],
                    'net_kobo' => $calc['net_kobo'],
                    'status' => 'draft',
                ]);

                $created++;
            }
        });

        return $created;
    }

    /**
     * @throws AuthorizationException|ValidationException
     */
    public function approvePayroll(int $payrollId, User $approver): Payroll
    {
        /** @var Payroll $payroll */
        $payroll = Payroll::query()->withoutSchoolScope()->findOrFail($payrollId);

        $allowed = $this->tenantContext->runFor(
            (int) $payroll->school_id,
            fn (): bool => Gate::forUser($approver)->allows('approve', $payroll),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only Admin or Bursar can approve payroll.');
        }

        if ($payroll->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => ['Only draft payroll records can be approved.'],
            ]);
        }

        $payroll->update([
            'status' => 'approved',
            'approved_by' => $approver->getKey(),
        ]);

        Log::info('Payroll approved', [
            'school_id' => $payroll->school_id,
            'payroll_id' => $payroll->getKey(),
            'approved_by' => $approver->getKey(),
        ]);

        return $payroll->refresh();
    }

    /**
     * @throws AuthorizationException|ValidationException
     */
    public function markPayrollPaid(int $payrollId, User $payer): Payroll
    {
        /** @var Payroll $payroll */
        $payroll = Payroll::query()->withoutSchoolScope()->findOrFail($payrollId);

        $allowed = $this->tenantContext->runFor(
            (int) $payroll->school_id,
            fn (): bool => Gate::forUser($payer)->allows('markPaid', $payroll),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only Admin or Bursar can mark payroll as paid.');
        }

        if ($payroll->status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => ['Only approved payroll records can be marked as paid.'],
            ]);
        }

        $payroll->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->generatePayslip($payroll);

        return $payroll->refresh();
    }

    public function generatePayslip(Payroll $payroll): string
    {
        return $this->payslipService->generate($payroll);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAppraisal(int $staffId, User $reviewer, array $data): Appraisal
    {
        $staff = User::query()->withoutSchoolScope()->findOrFail($staffId);
        $schoolId = (int) ($staff->school_id ?? $reviewer->school_id);

        $punctuality = (int) ($data['punctuality_score'] ?? 4);
        $syllabus = isset($data['syllabus_coverage_score']) ? (int) $data['syllabus_coverage_score'] : null;
        $passRate = (int) ($data['student_pass_rate_score'] ?? 4);
        $discipline = (int) ($data['discipline_score'] ?? 4);

        if ($syllabus === null) {
            $currentTerm = Term::query()->forSchool($schoolId)->where('is_current', true)->first();
            if ($currentTerm !== null) {
                $perf = $this->getTeacherPerformance($staffId, $currentTerm->getKey());
                $syllabus = max(1, min(5, (int) round($perf['syllabus_coverage'] / 20)));
            } else {
                $syllabus = 4;
            }
        }

        $overall = round(($punctuality + $syllabus + $passRate + $discipline) / 4, 2);

        return Appraisal::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $staffId,
            'reviewer_id' => $reviewer->getKey(),
            'period' => (string) ($data['period'] ?? date('Y').' Term 1'),
            'punctuality_score' => $punctuality,
            'syllabus_coverage_score' => $syllabus,
            'student_pass_rate_score' => $passRate,
            'discipline_score' => $discipline,
            'overall_score' => $overall,
            'comments' => $data['comments'] ?? null,
            'status' => $data['status'] ?? 'submitted',
        ]);
    }

    /**
     * Compute teacher performance from StaffAttendance, Academics syllabus coverage, and Exams pass rate.
     *
     * @return array{punctuality: float, syllabus_coverage: float, student_pass_rate: float, overall: float}
     */
    public function getTeacherPerformance(int $teacherId, int $termId): array
    {
        $teacher = User::query()->withoutSchoolScope()->findOrFail($teacherId);
        $schoolId = (int) $teacher->school_id;

        // 1. Punctuality from StaffAttendance
        $staffLogs = StaffAttendance::query()
            ->forSchool($schoolId)
            ->where('user_id', $teacherId)
            ->get(['status']);
        $punctuality = $staffLogs->isEmpty()
            ? 100.0
            : round(($staffLogs->where('status', 'present')->count() / $staffLogs->count()) * 100, 2);

        // 2. Syllabus coverage from AcademicsService across teacher's assigned class+subjects
        $assignments = ClassSubject::query()
            ->forSchool($schoolId)
            ->where('teacher_id', $teacherId)
            ->get();

        $syllabusCoverage = 0.0;
        if ($assignments->isNotEmpty()) {
            $coverages = $assignments->map(fn (ClassSubject $cs): float => $this->academicsService->getSyllabusCoverage(
                $teacherId,
                (int) $cs->subject_id,
                (int) $cs->class_id,
                $termId,
            ));
            $syllabusCoverage = round((float) $coverages->avg(), 2);
        }

        // 3. Student pass rate (% students with total >= 50 in teacher's assigned class+subjects)
        $passRate = 100.0;
        if ($assignments->isNotEmpty()) {
            $totalResults = 0;
            $passedResults = 0;

            foreach ($assignments as $cs) {
                $rows = Result::query()
                    ->forSchool($schoolId)
                    ->where('term_id', $termId)
                    ->where('class_id', $cs->class_id)
                    ->where('subject_id', $cs->subject_id)
                    ->get(['total']);

                $totalResults += $rows->count();
                $passedResults += $rows->filter(fn (Result $r): bool => (float) $r->total >= 50.0)->count();
            }

            if ($totalResults > 0) {
                $passRate = round(($passedResults / $totalResults) * 100, 2);
            }
        }

        $overall = round(($punctuality + $syllabusCoverage + $passRate) / 3, 2);

        return [
            'punctuality' => $punctuality,
            'syllabus_coverage' => $syllabusCoverage,
            'student_pass_rate' => $passRate,
            'overall' => $overall,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitJobApplication(JobPosting $posting, array $data, ?UploadedFile $cv = null): JobApplication
    {
        $cvPath = $cv !== null
            ? $cv->store("hr/{$posting->school_id}/cvs", 'local')
            : (string) ($data['cv_path'] ?? 'hr/cvs/placeholder.pdf');

        return JobApplication::query()->forSchool($posting->school_id)->create([
            'school_id' => $posting->school_id,
            'job_posting_id' => $posting->getKey(),
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'cv_path' => $cvPath,
            'cover_letter' => $data['cover_letter'] ?? null,
            'status' => 'pending',
        ]);
    }

    protected function generateUniqueStaffNo(int $schoolId): string
    {
        $year = date('Y');

        do {
            $random = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $staffNo = "STF-{$year}-{$random}";
        } while (
            StaffProfile::withTrashed()
                ->forSchool($schoolId)
                ->where('staff_no', $staffNo)
                ->exists()
        );

        return $staffNo;
    }
}
