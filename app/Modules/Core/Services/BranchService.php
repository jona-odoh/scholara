<?php

namespace App\Modules\Core\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\SchoolGroup;
use App\Modules\Core\Models\StudentTransfer;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\FeeStructure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BranchService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AnalyticsService $analyticsService,
    ) {}

    public function createSchoolGroup(
        int $ownerId,
        string $name,
        string $plan = 'basic',
        ?int $maxSchools = null,
        ?int $maxStudents = null,
    ): SchoolGroup {
        User::query()->withoutSchoolScope()->findOrFail($ownerId);

        $defaults = match ($plan) {
            'premium' => ['schools' => 20, 'students' => 10000],
            'basic' => ['schools' => 5, 'students' => 1500],
            default => ['schools' => 1, 'students' => 100],
        };

        return SchoolGroup::query()->create([
            'name' => trim($name),
            'owner_id' => $ownerId,
            'subscription_plan' => $plan,
            'subscription_expires_at' => now()->addYear(),
            'max_schools' => $maxSchools ?? $defaults['schools'],
            'max_students' => $maxStudents ?? $defaults['students'],
        ]);
    }

    /**
     * Create a new branch school under a SchoolGroup. Optionally copy subjects, classes, and fee structures from main branch.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createBranch(int $groupId, array $data, bool $copySettings = false): School
    {
        /** @var SchoolGroup $group */
        $group = SchoolGroup::query()->findOrFail($groupId);

        $currentCount = $group->schools()->count();
        if ($currentCount >= $group->max_schools) {
            throw ValidationException::withMessages([
                'school_group_id' => ["School group '{$group->name}' has reached its maximum branch limit ({$group->max_schools})."],
            ]);
        }

        $mainBranch = $group->schools()->where('is_main_branch', true)->first();
        $name = trim((string) $data['name']);
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'BRN', 0, 3));
        $branchNumber = str_pad((string) ($currentCount + 1), 2, '0', STR_PAD_LEFT);
        $branchCode = $data['branch_code'] ?? "{$prefix}-{$branchNumber}";

        $slug = $data['slug'] ?? Str::slug($name).'-'.strtolower(Str::random(4));
        $code = $data['code'] ?? $prefix.'-'.strtoupper(Str::random(4));

        return DB::transaction(function () use ($group, $mainBranch, $data, $name, $branchCode, $slug, $code, $copySettings): School {
            $branch = School::query()->create([
                'school_group_id' => $group->getKey(),
                'parent_school_id' => $mainBranch?->getKey(),
                'name' => $name,
                'slug' => $slug,
                'code' => $code,
                'branch_code' => $branchCode,
                'is_main_branch' => $mainBranch === null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'timezone' => $data['timezone'] ?? ($mainBranch?->timezone ?? 'Africa/Lagos'),
                'currency' => $data['currency'] ?? ($mainBranch?->currency ?? 'NGN'),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($copySettings && $mainBranch !== null) {
                $this->copyBranchSettings($mainBranch, $branch);
            }

            return $branch;
        });
    }

    /**
     * Switch active branch context for a user after verifying group membership.
     *
     * @throws AuthorizationException
     */
    public function switchBranch(int $userId, int $schoolId): School
    {
        /** @var User $user */
        $user = User::query()->withoutSchoolScope()->findOrFail($userId);
        /** @var School $targetSchool */
        $targetSchool = School::query()->findOrFail($schoolId);

        if (! $this->userCanAccessBranch($user, $targetSchool)) {
            throw new AuthorizationException('You do not belong to this school group and cannot switch to this branch.');
        }

        $this->tenantContext->setSchoolId((int) $targetSchool->getKey());

        if (request()->hasSession()) {
            request()->session()->put(
                (string) config('scholara.tenancy.session_key', 'scholara.current_school_id'),
                (int) $targetSchool->getKey(),
            );
        }

        return $targetSchool;
    }

    /**
     * Aggregate analytics across all branches in a SchoolGroup (Group Owner & Super Admin only).
     *
     * @return array{
     *     group_id: int,
     *     group_name: string,
     *     total_branches: int,
     *     total_students: int,
     *     total_revenue_kobo: int,
     *     outstanding_fees_kobo: int,
     *     attendance_avg: float,
     *     top_branch: ?string,
     *     branches: list<array<string, mixed>>
     * }
     *
     * @throws AuthorizationException
     */
    public function getGroupReport(int $groupId, ?User $actor = null): array
    {
        /** @var SchoolGroup $group */
        $group = SchoolGroup::query()->with('schools')->findOrFail($groupId);

        if ($actor !== null && ! $actor->is_super_admin && (int) $group->owner_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('Only the School Group Owner or Super Admin can view group reports.');
        }

        $totalStudents = 0;
        $totalRevenueKobo = 0;
        $outstandingFeesKobo = 0;
        $attendanceSum = 0.0;
        $branchRows = [];
        $topBranchName = null;
        $topBranchScore = -1.0;

        foreach ($group->schools as $branch) {
            $stats = $this->analyticsService->getDashboardStats((int) $branch->getKey());

            $totalStudents += $stats['total_students'];
            $totalRevenueKobo += $stats['revenue_this_term_kobo'];
            $outstandingFeesKobo += $stats['outstanding_fees_kobo'];
            $attendanceSum += $stats['attendance_today'];

            $branchRows[] = [
                'school_id' => (int) $branch->getKey(),
                'name' => $branch->name,
                'branch_code' => $branch->branch_code ?? $branch->code,
                'is_main_branch' => (bool) $branch->is_main_branch,
                'total_students' => $stats['total_students'],
                'revenue_kobo' => $stats['revenue_this_term_kobo'],
                'outstanding_fees_kobo' => $stats['outstanding_fees_kobo'],
                'attendance_today' => $stats['attendance_today'],
                'avg_score' => $stats['avg_score'],
            ];

            $rankMetric = $stats['avg_score'] > 0 ? $stats['avg_score'] : (float) $stats['total_students'];
            if ($rankMetric > $topBranchScore) {
                $topBranchScore = $rankMetric;
                $topBranchName = $branch->name;
            }
        }

        $branchCount = count($branchRows);
        $attendanceAvg = $branchCount > 0 ? round($attendanceSum / $branchCount, 1) : 0.0;

        return [
            'group_id' => (int) $group->getKey(),
            'group_name' => $group->name,
            'total_branches' => $branchCount,
            'total_students' => $totalStudents,
            'total_revenue_kobo' => $totalRevenueKobo,
            'outstanding_fees_kobo' => $outstandingFeesKobo,
            'attendance_avg' => $attendanceAvg,
            'top_branch' => $topBranchName,
            'branches' => $branchRows,
        ];
    }

    /**
     * Transfer a student from one branch school to another and log the transfer.
     * Existing academic history remains in the originating branch.
     *
     * @throws ValidationException
     */
    public function transferStudent(
        int $studentId,
        int $fromSchoolId,
        int $toSchoolId,
        string $reason,
        ?int $transferredBy = null,
    ): StudentTransfer {
        if ($fromSchoolId === $toSchoolId) {
            throw ValidationException::withMessages([
                'to_school_id' => ['Destination branch must be different from the current branch.'],
            ]);
        }

        School::query()->findOrFail($fromSchoolId);
        School::query()->findOrFail($toSchoolId);

        /** @var Student $student */
        $student = Student::query()->forSchool($fromSchoolId)->findOrFail($studentId);

        return DB::transaction(function () use ($student, $fromSchoolId, $toSchoolId, $reason, $transferredBy): StudentTransfer {
            $transfer = StudentTransfer::query()->forSchool($fromSchoolId)->create([
                'school_id' => $fromSchoolId,
                'student_id' => $student->getKey(),
                'from_school_id' => $fromSchoolId,
                'to_school_id' => $toSchoolId,
                'reason' => trim($reason),
                'transferred_by' => $transferredBy ?? Auth::id(),
            ]);

            $student->update([
                'school_id' => $toSchoolId,
                'class_id' => null,
            ]);

            return $transfer->load(['student', 'fromSchool', 'toSchool']);
        });
    }

    protected function userCanAccessBranch(User $user, School $targetSchool): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id === (int) $targetSchool->getKey()) {
            return true;
        }

        if ($targetSchool->school_group_id === null) {
            return false;
        }

        /** @var SchoolGroup|null $group */
        $group = SchoolGroup::query()->find($targetSchool->school_group_id);
        if ($group !== null && (int) $group->owner_id === (int) $user->getKey()) {
            return true;
        }

        // Check if user's own school is in the same SchoolGroup
        if ($user->school_id !== null) {
            $userSchool = School::query()->find($user->school_id);
            if ($userSchool !== null && (int) $userSchool->school_group_id === (int) $targetSchool->school_group_id) {
                return true;
            }
        }

        // Check if user has a Spatie role scoped to the target school team
        return DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where('model_id', $user->getKey())
            ->where('school_id', $targetSchool->getKey())
            ->exists();
    }

    protected function copyBranchSettings(School $source, School $target): void
    {
        $sourceId = (int) $source->getKey();
        $targetId = (int) $target->getKey();

        // Copy AcademicYear + Current Term if present
        $sourceYear = AcademicYear::query()->forSchool($sourceId)->where('is_current', true)->first();
        $targetTerm = null;

        if ($sourceYear !== null) {
            $targetYear = AcademicYear::query()->forSchool($targetId)->create([
                'school_id' => $targetId,
                'name' => $sourceYear->name,
                'start_date' => $sourceYear->start_date,
                'end_date' => $sourceYear->end_date,
                'is_current' => true,
                'is_active' => true,
            ]);

            $sourceTerm = Term::query()->forSchool($sourceId)->where('is_current', true)->first();
            if ($sourceTerm !== null) {
                $targetTerm = Term::query()->forSchool($targetId)->create([
                    'school_id' => $targetId,
                    'academic_year_id' => $targetYear->getKey(),
                    'name' => $sourceTerm->name,
                    'starts_at' => $sourceTerm->starts_at,
                    'ends_at' => $sourceTerm->ends_at,
                    'is_current' => true,
                ]);
            }
        }

        // Copy Subjects
        $sourceSubjects = Subject::query()->forSchool($sourceId)->get();
        foreach ($sourceSubjects as $subject) {
            Subject::query()->forSchool($targetId)->create([
                'school_id' => $targetId,
                'name' => $subject->name,
                'code' => $subject->code,
                'department' => $subject->department,
                'is_core' => $subject->is_core,
                'description' => $subject->description,
            ]);
        }

        // Copy Classes and map old_class_id => new_class_id for FeeStructures
        $classMap = [];
        $sourceClasses = SchoolClass::query()->forSchool($sourceId)->get();
        foreach ($sourceClasses as $class) {
            $newClass = SchoolClass::query()->forSchool($targetId)->create([
                'school_id' => $targetId,
                'name' => $class->name,
                'arm' => $class->arm,
                'capacity' => $class->capacity,
                'room' => $class->room,
                'status' => $class->status,
            ]);
            $classMap[$class->getKey()] = $newClass->getKey();
        }

        // Copy FeeStructures if target term & classes exist
        if ($targetTerm !== null && $classMap !== []) {
            $sourceFees = FeeStructure::query()->forSchool($sourceId)->where('is_active', true)->get();
            foreach ($sourceFees as $fee) {
                $newClassId = $classMap[$fee->class_id] ?? null;
                if ($newClassId === null) {
                    continue;
                }

                FeeStructure::query()->forSchool($targetId)->firstOrCreate(
                    [
                        'school_id' => $targetId,
                        'class_id' => $newClassId,
                        'term_id' => $targetTerm->getKey(),
                        'name' => $fee->name,
                    ],
                    [
                        'amount_kobo' => $fee->amount_kobo,
                        'is_mandatory' => $fee->is_mandatory,
                        'due_date' => $fee->due_date,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
