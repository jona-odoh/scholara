<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Services\ResultService;
use Spatie\Permission\Models\Role;

it('preserves secondary school CA1 + CA2 + Exam grading and position ranking regression-free', function (): void {
    $school = School::factory()->create(['school_type' => 'secondary']);
    app(TenantContext::class)->setSchoolId($school->id);

    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->forSchool($school)->create();
    app(TenantContext::class)->runFor($school->id, fn () => $admin->assignRole('admin'));

    $year = AcademicYear::factory()->forSchool($school)->create(['is_current' => true]);
    $term = Term::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);
    $class = SchoolClass::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'JSS1',
        'arm' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);
    $math = Subject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'Mathematics',
        'code' => 'MTH101',
        'department' => 'Science',
        'is_core' => true,
    ]);
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id, 'created_by' => $admin->id]);

    $resultService = app(ResultService::class);
    $ca1 = $resultService->createAssessment($term->id, $class->id, $math->id, 'ca1', 20, $admin->id);
    $ca2 = $resultService->createAssessment($term->id, $class->id, $math->id, 'ca2', 20, $admin->id);
    $exam = $resultService->createAssessment($term->id, $class->id, $math->id, 'exam', 60, $admin->id);

    $resultService->enterScore($ca1->id, $student->id, 18, $admin);
    $resultService->enterScore($ca2->id, $student->id, 16, $admin);
    $resultService->enterScore($exam->id, $student->id, 46, $admin);

    $results = $resultService->calculateResult($student->id, $term->id, $class->id);
    expect($results->count())->toBe(1)
        ->and((float) $results->first()->total)->toBe(80.0)
        ->and($results->first()->grade)->toBe('A')
        ->and($results->first()->position)->toBe(1);
});
