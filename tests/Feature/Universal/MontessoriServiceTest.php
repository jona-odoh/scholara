<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Result;
use App\Modules\Exams\Services\ResultService;
use App\Modules\Universal\Services\MontessoriService;

it('records Montessori observations, computes mastery percentage, and creates NO numeric grades', function (): void {
    $school = School::factory()->create(['school_type' => 'montessori']);
    app(TenantContext::class)->setSchoolId($school->id);
    $guide = User::factory()->forSchool($school)->create();
    $year = AcademicYear::factory()->forSchool($school)->create(['is_current' => true]);
    $term = Term::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'Cycle 1',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);
    $env = SchoolClass::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'Casa 1',
        'arm' => 'A',
        'capacity' => 20,
        'status' => 'active',
    ]);
    $child = Student::factory()->forSchool($school)->create(['class_id' => $env->id, 'created_by' => $guide->id]);

    $service = app(MontessoriService::class);
    $service->recordObservation(['school_id' => $school->id, 'student_id' => $child->id, 'area' => 'practical_life', 'activity' => 'Pouring Water', 'level' => 'mastered', 'guide_id' => $guide->id]);
    $service->recordObservation(['school_id' => $school->id, 'student_id' => $child->id, 'area' => 'practical_life', 'activity' => 'Button Frame', 'level' => 'developing', 'guide_id' => $guide->id]);

    $progress = $service->getChildProgress($child->id);
    expect($progress['overall_percentage'])->toBe(50.0)
        ->and($progress['areas']['practical_life']['mastered'])->toBe(1)
        ->and($progress['areas']['practical_life']['total'])->toBe(2);

    // Calling ResultService->calculateResult on a Montessori school skips numeric grades
    $results = app(ResultService::class)->calculateResult($child->id, $term->id, $env->id);
    expect($results->count())->toBe(0)
        ->and(Result::query()->forSchool($school->id)->count())->toBe(0);
});
