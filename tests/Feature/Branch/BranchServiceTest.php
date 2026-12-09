<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\StudentTransfer;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BranchService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\FeeStructure;
use Illuminate\Auth\Access\AuthorizationException;

it('creates branches with copied settings, validates switchBranch, transfers students with audit log, and aggregates group reports', function (): void {
    $owner = User::factory()->create(['is_super_admin' => false]);
    $outsiderSchool = School::factory()->create(['name' => 'Outsider School']);
    $outsider = User::factory()->forSchool($outsiderSchool)->create(['is_super_admin' => false]);

    $branchService = app(BranchService::class);

    $group = $branchService->createSchoolGroup($owner->id, 'Lagos Schools Group', 'premium', 5, 2000);
    $main = $branchService->createBranch($group->id, [
        'name' => 'Lekki Main Branch',
        'branch_code' => 'LEK-01',
    ]);

    app(TenantContext::class)->setSchoolId($main->id);

    $year = AcademicYear::factory()->forSchool($main)->create(['is_current' => true]);
    $term = Term::query()->forSchool($main->id)->create([
        'school_id' => $main->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);
    $class = SchoolClass::query()->forSchool($main->id)->create([
        'school_id' => $main->id,
        'name' => 'JSS1',
        'arm' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);
    Subject::query()->forSchool($main->id)->create([
        'school_id' => $main->id,
        'name' => 'Mathematics',
        'code' => 'MTH101',
        'department' => 'Science',
        'is_core' => true,
    ]);
    FeeStructure::query()->forSchool($main->id)->create([
        'school_id' => $main->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
        'is_mandatory' => true,
        'is_active' => true,
    ]);

    // 1. createBranch with copySettings=true copies classes, subjects, and fee structures
    $ikeja = $branchService->createBranch($group->id, [
        'name' => 'Ikeja Branch',
        'branch_code' => 'IKE-02',
    ], copySettings: true);

    expect($ikeja->parent_school_id)->toBe($main->id)
        ->and($ikeja->is_main_branch)->toBeFalse()
        ->and(SchoolClass::query()->forSchool($ikeja->id)->count())->toBe(1)
        ->and(Subject::query()->forSchool($ikeja->id)->count())->toBe(1)
        ->and(FeeStructure::query()->forSchool($ikeja->id)->count())->toBe(1);

    // 2. switchBranch rejects outsider, allows group owner
    expect(fn () => $branchService->switchBranch($outsider->id, $ikeja->id))
        ->toThrow(AuthorizationException::class);

    $switched = $branchService->switchBranch($owner->id, $ikeja->id);
    expect($switched->id)->toBe($ikeja->id);

    // 3. transferStudent moves student + creates transfer log
    $student1 = Student::factory()->forSchool($main)->create(['class_id' => $class->id, 'created_by' => $owner->id, 'status' => 'active']);
    $student2 = Student::factory()->forSchool($main)->create(['class_id' => $class->id, 'created_by' => $owner->id, 'status' => 'active']);

    $transfer = $branchService->transferStudent($student2->id, $main->id, $ikeja->id, 'Parent relocated', $owner->id);

    expect($transfer)->toBeInstanceOf(StudentTransfer::class)
        ->and($student2->refresh()->school_id)->toBe($ikeja->id)
        ->and(StudentTransfer::query()->forSchool($main->id)->count())->toBe(1);

    // 4. getGroupReport sums across both branches (1 in Main + 1 in Ikeja = 2 total)
    $report = $branchService->getGroupReport($group->id, $owner);
    expect($report['total_branches'])->toBe(2)
        ->and($report['total_students'])->toBe(2);

    // Outsider cannot view group report
    expect(fn () => $branchService->getGroupReport($group->id, $outsider))
        ->toThrow(AuthorizationException::class);
});
