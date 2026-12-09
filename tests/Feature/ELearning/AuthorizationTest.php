<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Services\ELearningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

it('blocks cross-class assignment submission, unassigned teacher grading, and viewing unpublished lessons', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'ELearning Auth School']);
    $classA = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $classB = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS2', 'arm' => 'A']);
    $subject = Subject::factory()->forSchool($school)->create();

    $assignedTeacher = User::factory()->forSchool($school)->create();
    $unassignedTeacher = User::factory()->forSchool($school)->create();
    $studentUserA = User::factory()->forSchool($school)->create();

    app(TenantContext::class)->runFor($school->id, function () use ($assignedTeacher, $unassignedTeacher, $studentUserA): void {
        $assignedTeacher->assignRole('teacher');
        $unassignedTeacher->assignRole('teacher');
        $studentUserA->assignRole('student');
    });

    $studentA = Student::factory()->forSchool($school)->create([
        'class_id' => $classA->id,
        'user_id' => $studentUserA->id,
    ]);
    $studentB = Student::factory()->forSchool($school)->create(['class_id' => $classB->id]);

    $service = app(ELearningService::class);

    $assignmentA = $service->createAssignment([
        'school_id' => $school->id,
        'class_id' => $classA->id,
        'subject_id' => $subject->id,
        'teacher_id' => $assignedTeacher->id,
        'title' => 'Class A Assignment',
        'instructions' => 'Complete it.',
        'due_date' => now()->addDay(),
        'max_score' => 20,
        'is_published' => true,
    ]);

    // Student B (Class B) cannot submit for Class A assignment
    expect(fn () => $service->submitAssignment($studentB->id, $assignmentA->id, null, 'Wrong class'))
        ->toThrow(AuthorizationException::class);

    // Student A submits; unassigned teacher CANNOT grade it
    $sub = $service->submitAssignment($studentA->id, $assignmentA->id, null, 'My answer');
    expect(fn () => $service->gradeSubmission($sub->id, 15, 'No', $unassignedTeacher))
        ->toThrow(AuthorizationException::class);

    // Student cannot view unpublished lesson
    $draftLesson = $service->createLesson([
        'school_id' => $school->id,
        'subject_id' => $subject->id,
        'class_id' => $classA->id,
        'teacher_id' => $assignedTeacher->id,
        'title' => 'Secret Draft Lesson',
        'type' => 'text',
        'is_published' => false,
    ]);

    app(TenantContext::class)->runFor($school->id, function () use ($studentUserA, $draftLesson): void {
        expect(Gate::forUser($studentUserA)->allows('view', $draftLesson))->toBeFalse();
    });

    // Portal lessons & quizzes pages work cleanly for Student A and hide draft lesson
    $this->actingAs($studentUserA)
        ->get(route('portal.lessons'))
        ->assertSuccessful()
        ->assertDontSee('Secret Draft Lesson');

    $this->actingAs($studentUserA)->get(route('portal.assignments'))->assertSuccessful();
    $this->actingAs($studentUserA)->get(route('portal.quizzes'))->assertSuccessful();
});
