<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Exams\Models\ScoreAudit;
use App\Modules\Exams\Services\ResultService;

it('creates an immutable ScoreAudit record with old_score and new_score whenever a score is updated', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Audit Trail School'],
        adminData: ['name' => 'Admin', 'email' => 'audit-admin@school.test', 'password' => 'password123'],
    );
    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $subject = Subject::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $admin = User::query()->forSchool($school)->where('email', 'audit-admin@school.test')->first();

    $service = app(ResultService::class);
    $assessment = $service->createAssessment($term->id, $class->id, $subject->id, 'ca1', 20, $admin->id);

    // Initial entry
    $score = $service->enterScore($assessment->id, $student->id, 12.0, $admin);
    expect(ScoreAudit::query()->forSchool($school)->where('score_id', $score->id)->count())->toBe(0);

    // Update triggers audit log
    $service->enterScore($assessment->id, $student->id, 17.5, $admin, 'Script re-marked');

    $audit = ScoreAudit::query()->forSchool($school)->where('score_id', $score->id)->first();
    expect($audit)->not->toBeNull()
        ->and((float) $audit->old_score)->toBe(12.0)
        ->and((float) $audit->new_score)->toBe(17.5)
        ->and($audit->changed_by)->toBe($admin->id)
        ->and($audit->reason)->toBe('Script re-marked');
});
