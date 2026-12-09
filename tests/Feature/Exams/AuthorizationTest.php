<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Services\ResultService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

it('restricts score entry to assigned subject teachers or admins, and hides unpublished results from students and parents', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Auth Exams School'],
        adminData: ['name' => 'Admin', 'email' => 'exams-admin@school.test', 'password' => 'password123'],
    );
    $year = AcademicYear::factory()->forSchool($school)->create();
    $academics = app(AcademicsService::class);
    $term = $academics->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $subject = Subject::factory()->forSchool($school)->create();
    $assignedTeacher = User::factory()->forSchool($school)->create();
    $unassignedTeacher = User::factory()->forSchool($school)->create();
    $parentUser = User::factory()->forSchool($school)->create();
    $studentUser = User::factory()->forSchool($school)->create();
    $admin = User::query()->forSchool($school)->where('email', 'exams-admin@school.test')->first();

    app(TenantContext::class)->runFor($school->id, function () use ($assignedTeacher, $unassignedTeacher, $parentUser, $studentUser): void {
        $assignedTeacher->assignRole('teacher');
        $unassignedTeacher->assignRole('teacher');
        $parentUser->assignRole('parent');
        $studentUser->assignRole('student');
    });

    $academics->assignTeacherToClassSubject($class, $subject, $assignedTeacher);

    $student = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'parent_id' => $parentUser->id,
        'user_id' => $studentUser->id,
    ]);

    $service = app(ResultService::class);
    $assessment = $service->createAssessment($term->id, $class->id, $subject->id, 'exam', 60, $admin->id);

    // Unassigned teacher cannot enter scores
    expect(fn () => $service->enterScore($assessment->id, $student->id, 50, $unassignedTeacher))
        ->toThrow(AuthorizationException::class);

    // Assigned teacher CAN enter scores
    $score = $service->enterScore($assessment->id, $student->id, 52, $assignedTeacher);
    expect((float) $score->score)->toBe(52.0);

    $results = $service->calculateResult($student->id, $term->id, $class->id);
    $result = $results->first();

    // Unpublished result hidden from student & parent
    app(TenantContext::class)->runFor($school->id, function () use ($studentUser, $parentUser, $result): void {
        expect(Gate::forUser($studentUser)->allows('view', $result))->toBeFalse()
            ->and(Gate::forUser($parentUser)->allows('view', $result))->toBeFalse();
    });

    // After publishing, student & parent CAN view
    $service->publishResults($class->id, $term->id, $admin, generatePdfs: false);
    $result->refresh();

    app(TenantContext::class)->runFor($school->id, function () use ($studentUser, $parentUser, $result): void {
        expect(Gate::forUser($studentUser)->allows('view', $result))->toBeTrue()
            ->and(Gate::forUser($parentUser)->allows('view', $result))->toBeTrue();
    });

    // Filament admin pages accessible to school admin
    $this->actingAs($admin)->get('/admin/assessments')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/score-entry')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/results')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/report-cards')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/result-pins')->assertSuccessful();
});
