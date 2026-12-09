<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\ELearning\Services\ELearningService;
use Illuminate\Validation\ValidationException;

it('detects late assignment submissions, validates max score on grading, blocks second quiz attempt, auto-grades MCQ, and enforces server-side CBT timeout', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'CBT Test Academy'],
        adminData: ['name' => 'Admin', 'email' => 'cbt-admin@school.test', 'password' => 'password123'],
    );
    $admin = User::query()->forSchool($school)->where('email', 'cbt-admin@school.test')->first();
    $class = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $subject = Subject::factory()->forSchool($school)->create(['name' => 'Mathematics', 'code' => 'MTH101']);
    $student1 = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $student2 = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);

    $service = app(ELearningService::class);

    // 1. Late assignment submission detection
    $pastAssignment = $service->createAssignment([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $admin->id,
        'title' => 'Past Due Homework',
        'instructions' => 'Submit work.',
        'due_date' => now()->subDay(),
        'max_score' => 20,
        'is_published' => true,
    ]);

    $submission = $service->submitAssignment($student1->id, $pastAssignment->id, null, 'Late answer');
    expect($submission->status)->toBe('late');

    // 2. Grade validates max_score
    expect(fn () => $service->gradeSubmission($submission->id, 25, 'Too high', $admin))
        ->toThrow(ValidationException::class);

    $graded = $service->gradeSubmission($submission->id, 18, 'Well done', $admin);
    expect($graded->status)->toBe('graded')
        ->and((float) $graded->score)->toBe(18.0);

    // 3. Quiz + MCQ auto-grading + single attempt enforcement
    $quiz = $service->createQuiz([
        'school_id' => $school->id,
        'title' => 'Math CBT',
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $admin->id,
        'duration_minutes' => 10,
        'total_marks' => 4,
        'pass_mark' => 2,
        'is_published' => true,
    ]);

    $q1 = $service->addQuestion($quiz->id, [
        'question_text' => '2 + 2 = ?',
        'type' => 'mcq',
        'options' => ['A' => '4', 'B' => '5'],
        'correct_answer' => 'A',
        'marks' => 2,
    ]);
    $q2 = $service->addQuestion($quiz->id, [
        'question_text' => 'Earth is round.',
        'type' => 'true_false',
        'correct_answer' => 'true',
        'marks' => 2,
    ]);

    $attempt1 = $service->startQuizAttempt($quiz->id, $student1->id);
    expect($attempt1->status)->toBe('in_progress');

    // Second attempt blocked
    expect(fn () => $service->startQuizAttempt($quiz->id, $student1->id))
        ->toThrow(ValidationException::class);

    // Auto-grade MCQ + True/False: 1 right (2 marks), 1 wrong (0 marks) => 2.0
    $result1 = $service->submitQuizAttempt($attempt1->id, [
        $q1->id => 'A',
        $q2->id => 'false',
    ]);
    expect($result1->status)->toBe('graded')
        ->and((float) $result1->score)->toBe(2.0);

    // 4. Server-side timeout auto-submits with status = 'timeout'
    $attempt2 = $service->startQuizAttempt($quiz->id, $student2->id);
    $attempt2->update(['started_at' => now()->subMinutes(15)]); // Exceeded 10-min duration

    $timedOut = $service->submitQuizAttempt($attempt2->id, [
        $q1->id => 'A',
        $q2->id => 'true',
    ]);
    expect($timedOut->status)->toBe('timeout')
        ->and($timedOut->time_remaining_seconds)->toBe(0)
        ->and((float) $timedOut->score)->toBe(4.0);
});
