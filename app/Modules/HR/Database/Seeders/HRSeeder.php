<?php

namespace App\Modules\HR\Database\Seeders;

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\HR\Models\Appraisal;
use App\Modules\HR\Models\JobApplication;
use App\Modules\HR\Models\JobPosting;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Models\StaffProfile;
use App\Modules\HR\Services\HRService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HRSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        $hrService = app(HRService::class);

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school, $hrService): void {
            $admin = User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();
            $teachers = User::query()->forSchool($school)->where('email', 'like', 'teacher%@scholara.test')->orderBy('id')->get();

            // 1. Seed 6 staff profiles: 1 Principal, 1 HOD, 1 Bursar, 3 Teachers
            $principalUser = User::query()->withoutSchoolScope()->firstOrCreate(
                ['email' => 'principal@scholara.test'],
                [
                    'school_id' => $school->getKey(),
                    'name' => 'Dr. Olumide Adesina',
                    'phone' => '08020001001',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ],
            );

            $bursarUser = User::query()->withoutSchoolScope()->firstOrCreate(
                ['email' => 'bursar@scholara.test'],
                [
                    'school_id' => $school->getKey(),
                    'name' => 'Mrs. Funke Balogun',
                    'phone' => '08020001002',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ],
            );

            $hodUser = $teachers->first() ?? User::query()->withoutSchoolScope()->firstOrCreate(
                ['email' => 'hod@scholara.test'],
                [
                    'school_id' => $school->getKey(),
                    'name' => 'Mr. Chinedu Eze',
                    'phone' => '08020001003',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ],
            );

            $staffSpecs = [
                ['user' => $principalUser, 'department' => 'Admin', 'position' => 'Principal', 'qualification' => 'M.Ed', 'salary' => 35000000],
                ['user' => $hodUser, 'department' => 'Academic', 'position' => 'HOD', 'qualification' => 'M.Sc', 'salary' => 22000000],
                ['user' => $bursarUser, 'department' => 'Admin', 'position' => 'Bursar', 'qualification' => 'B.Sc', 'salary' => 20000000],
            ];

            $teacherSlice = $teachers->slice(1, 3)->values();
            foreach ($teacherSlice as $idx => $tUser) {
                $staffSpecs[] = [
                    'user' => $tUser,
                    'department' => 'Academic',
                    'position' => 'Teacher',
                    'qualification' => $idx % 2 === 0 ? 'B.Ed' : 'B.Sc',
                    'salary' => 15000000,
                ];
            }

            foreach ($staffSpecs as $spec) {
                if (! StaffProfile::query()->forSchool($school)->where('user_id', $spec['user']->getKey())->exists()) {
                    $hrService->createStaffProfile($spec['user']->getKey(), [
                        'school_id' => $school->getKey(),
                        'department' => $spec['department'],
                        'position' => $spec['position'],
                        'qualification' => $spec['qualification'],
                        'employment_type' => 'full_time',
                        'date_joined' => now()->subYear()->toDateString(),
                        'basic_salary_kobo' => $spec['salary'],
                        'bank_name' => 'GTBank',
                        'account_number' => '0123456789',
                        'account_name' => $spec['user']->name,
                        'status' => 'active',
                    ]);
                }
            }

            // 2. Generate payroll for current month: 2 draft, 2 approved, 1 paid (with payslip PDF)
            $month = date('Y-m');
            $hrService->generatePayrollForMonth($month, $school->getKey());

            $payrolls = Payroll::query()->forSchool($school)->where('month', $month)->orderBy('id')->get();
            $approver = $admin ?? $bursarUser;

            if ($payrolls->count() >= 5 && $approver !== null) {
                // First 1 -> approved -> paid (generates payslip PDF)
                if ($payrolls[0]->status === 'draft') {
                    $hrService->approvePayroll($payrolls[0]->getKey(), $approver);
                    $hrService->markPayrollPaid($payrolls[0]->getKey(), $approver);
                }
                // Next 2 -> approved
                foreach ([1, 2] as $idx) {
                    if ($payrolls[$idx]->status === 'draft') {
                        $hrService->approvePayroll($payrolls[$idx]->getKey(), $approver);
                    }
                }
                // Remaining stay draft
            }

            // 3. Create 3 appraisals
            if (Appraisal::query()->forSchool($school)->count() < 3 && $approver !== null) {
                foreach ($teacherSlice->take(3) as $tUser) {
                    $hrService->createAppraisal($tUser->getKey(), $approver, [
                        'period' => date('Y').' Term 1',
                        'punctuality_score' => 5,
                        'syllabus_coverage_score' => 4,
                        'student_pass_rate_score' => 4,
                        'discipline_score' => 5,
                        'comments' => 'Consistent classroom delivery and strong student engagement.',
                        'status' => 'approved',
                    ]);
                }
            }

            // 4. Create 2 job postings + 4 applications
            if (JobPosting::query()->forSchool($school)->count() < 2) {
                $posting1 = JobPosting::query()->forSchool($school)->create([
                    'school_id' => $school->getKey(),
                    'title' => 'Senior Mathematics Teacher',
                    'department' => 'Academic',
                    'description' => 'Teach Senior Secondary Mathematics and prepare students for WAEC/JAMB.',
                    'requirements' => 'B.Sc/B.Ed in Mathematics, minimum 3 years teaching experience.',
                    'salary_range' => '₦180,000 - ₦250,000',
                    'deadline' => now()->addDays(30)->toDateString(),
                    'status' => 'open',
                    'created_by' => $admin?->getKey(),
                ]);

                $posting2 = JobPosting::query()->forSchool($school)->create([
                    'school_id' => $school->getKey(),
                    'title' => 'School Librarian',
                    'department' => 'Non-Academic',
                    'description' => 'Manage physical and digital library catalogue and reading clubs.',
                    'requirements' => 'B.LS in Library Science or equivalent.',
                    'salary_range' => '₦120,000 - ₦160,000',
                    'deadline' => now()->addDays(21)->toDateString(),
                    'status' => 'open',
                    'created_by' => $admin?->getKey(),
                ]);

                $applicants = [
                    [$posting1, 'Kemi Adeola', 'kemi.adeola@example.test', '08031110001', 'shortlisted'],
                    [$posting1, 'Ibrahim Sani', 'ibrahim.sani@example.test', '08031110002', 'pending'],
                    [$posting2, 'Chioma Obi', 'chioma.obi@example.test', '08031110003', 'pending'],
                    [$posting2, 'David Okon', 'david.okon@example.test', '08031110004', 'rejected'],
                ];

                foreach ($applicants as [$posting, $name, $email, $phone, $status]) {
                    JobApplication::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'job_posting_id' => $posting->getKey(),
                        'full_name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'cv_path' => 'hr/cvs/demo-cv.pdf',
                        'cover_letter' => "I am excited to apply for {$posting->title}.",
                        'status' => $status,
                    ]);
                }
            }
        });
    }
}
