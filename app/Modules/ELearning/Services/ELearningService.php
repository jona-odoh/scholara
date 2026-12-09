<?php

namespace App\Modules\ELearning\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Models\Assignment;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Models\Question;
use App\Modules\ELearning\Models\Quiz;
use App\Modules\ELearning\Models\QuizAttempt;
use App\Modules\ELearning\Models\Submission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ELearningService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLesson(array $data): Lesson
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Lesson::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'subject_id' => (int) $data['subject_id'],
            'class_id' => (int) $data['class_id'],
            'teacher_id' => (int) ($data['teacher_id'] ?? Auth::id()),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'] ?? 'text',
            'content_path' => $data['content_path'] ?? null,
            'content_url' => $data['content_url'] ?? null,
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'order' => (int) ($data['order'] ?? 0),
        ]);
    }

    public function publishLesson(Lesson $lesson): Lesson
    {
        $lesson->update(['is_published' => true]);

        return $lesson->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAssignment(array $data): Assignment
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Assignment::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
            'teacher_id' => (int) ($data['teacher_id'] ?? Auth::id()),
            'title' => $data['title'],
            'instructions' => $data['instructions'],
            'due_date' => $data['due_date'],
            'max_score' => (int) ($data['max_score'] ?? 100),
            'attachment_path' => $data['attachment_path'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
        ]);
    }

    public function publishAssignment(Assignment $assignment): Assignment
    {
        $assignment->update(['is_published' => true]);

        return $assignment->refresh();
    }

    /**
     * Submit a student's assignment (file and/or text).
     * Validates student belongs to assignment's class, stores file to storage/app/assignments,
     * and marks status as 'late' when submitted past due_date.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function submitAssignment(
        int $studentId,
        int $assignmentId,
        ?UploadedFile $file = null,
        ?string $textAnswer = null,
    ): Submission {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        /** @var Assignment $assignment */
        $assignment = Assignment::query()->withoutSchoolScope()->findOrFail($assignmentId);

        if ((int) $student->school_id !== (int) $assignment->school_id || (int) $student->class_id !== (int) $assignment->class_id) {
            throw new AuthorizationException('Student does not belong to the class for this assignment.');
        }

        if (! $assignment->is_published) {
            throw ValidationException::withMessages([
                'assignment_id' => ['This assignment is not published yet.'],
            ]);
        }

        if ($file === null && trim((string) $textAnswer) === '') {
            throw ValidationException::withMessages([
                'text_answer' => ['Please provide a file upload or written answer.'],
            ]);
        }

        $schoolId = (int) $assignment->school_id;
        $storedPath = $file !== null
            ? $file->store("assignments/{$schoolId}/{$assignment->getKey()}", 'local')
            : null;

        $isLate = now()->gt($assignment->due_date);

        return Submission::query()->forSchool($schoolId)->updateOrCreate(
            [
                'school_id' => $schoolId,
                'assignment_id' => $assignment->getKey(),
                'student_id' => $student->getKey(),
            ],
            [
                'file_path' => $storedPath,
                'text_answer' => $textAnswer,
                'submitted_at' => now(),
                'status' => $isLate ? 'late' : 'submitted',
            ],
        );
    }

    /**
     * Grade a student submission (restricted to assigned teacher or admin).
     *
     * @throws AuthorizationException|ValidationException
     */
    public function gradeSubmission(
        int $submissionId,
        float $score,
        ?string $feedback,
        User $teacher,
    ): Submission {
        /** @var Submission $submission */
        $submission = Submission::query()->withoutSchoolScope()->with('assignment')->findOrFail($submissionId);
        $schoolId = (int) $submission->school_id;

        $allowed = $this->tenantContext->runFor(
            $schoolId,
            fn (): bool => Gate::forUser($teacher)->allows('grade', $submission),
        );

        if (! $allowed) {
            throw new AuthorizationException('You are not authorized to grade submissions for this assignment.');
        }

        $maxScore = (float) ($submission->assignment?->max_score ?? 100);
        if ($score < 0 || $score > $maxScore) {
            throw ValidationException::withMessages([
                'score' => ["Score must be between 0 and {$maxScore}."],
            ]);
        }

        $submission->update([
            'score' => $score,
            'feedback' => $feedback,
            'graded_by' => $teacher->getKey(),
            'graded_at' => now(),
            'status' => 'graded',
        ]);

        return $submission->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createQuiz(array $data): Quiz
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Quiz::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'title' => $data['title'],
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
            'teacher_id' => (int) ($data['teacher_id'] ?? Auth::id()),
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 30),
            'total_marks' => (int) ($data['total_marks'] ?? 20),
            'pass_mark' => (int) ($data['pass_mark'] ?? 10),
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'randomize_questions' => (bool) ($data['randomize_questions'] ?? true),
            'allow_retake' => (bool) ($data['allow_retake'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addQuestion(int $quizId, array $data): Question
    {
        /** @var Quiz $quiz */
        $quiz = Quiz::query()->withoutSchoolScope()->findOrFail($quizId);

        $order = isset($data['order'])
            ? (int) $data['order']
            : ((int) Question::query()->forSchool($quiz->school_id)->where('quiz_id', $quizId)->max('order') + 1);

        return Question::query()->forSchool($quiz->school_id)->create([
            'school_id' => $quiz->school_id,
            'quiz_id' => $quiz->getKey(),
            'question_text' => $data['question_text'],
            'type' => $data['type'] ?? 'mcq',
            'options' => $data['options'] ?? null,
            'correct_answer' => (string) $data['correct_answer'],
            'marks' => (int) ($data['marks'] ?? 1),
            'order' => $order,
        ]);
    }

    /**
     * Start a server-timed CBT quiz attempt.
     * Enforces class membership, published status, time window, and single-attempt rule.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function startQuizAttempt(int $quizId, int $studentId): QuizAttempt
    {
        /** @var Quiz $quiz */
        $quiz = Quiz::query()->withoutSchoolScope()->findOrFail($quizId);
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        if ((int) $student->school_id !== (int) $quiz->school_id || (int) $student->class_id !== (int) $quiz->class_id) {
            throw new AuthorizationException('Student does not belong to the class for this quiz.');
        }

        if (! $quiz->is_published) {
            throw ValidationException::withMessages([
                'quiz_id' => ['This quiz is not published yet.'],
            ]);
        }

        if ($quiz->start_time !== null && now()->lt($quiz->start_time)) {
            throw ValidationException::withMessages([
                'quiz_id' => ['This quiz has not started yet.'],
            ]);
        }

        if ($quiz->end_time !== null && now()->gt($quiz->end_time)) {
            throw ValidationException::withMessages([
                'quiz_id' => ['This quiz window has closed.'],
            ]);
        }

        $existing = QuizAttempt::query()
            ->forSchool($quiz->school_id)
            ->where('quiz_id', $quiz->getKey())
            ->where('student_id', $student->getKey())
            ->first();

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'quiz_id' => ['You have already attempted this quiz. Multiple attempts are not allowed.'],
            ]);
        }

        $durationSeconds = (int) $quiz->duration_minutes * 60;

        return QuizAttempt::query()->forSchool($quiz->school_id)->create([
            'school_id' => $quiz->school_id,
            'quiz_id' => $quiz->getKey(),
            'student_id' => $student->getKey(),
            'started_at' => now(),
            'total_marks' => (int) $quiz->total_marks,
            'status' => 'in_progress',
            'answers' => [],
            'time_remaining_seconds' => $durationSeconds,
        ]);
    }

    /**
     * Authoritative server-side remaining seconds calculation (cannot be bypassed by refresh).
     */
    public function getServerRemainingSeconds(QuizAttempt $attempt): int
    {
        $attempt->loadMissing('quiz');
        $deadline = $attempt->started_at->copy()->addMinutes((int) $attempt->quiz->duration_minutes);
        $remaining = (int) now()->diffInSeconds($deadline, false);

        return max(0, $remaining);
    }

    /**
     * Submit a CBT quiz attempt with server-side timeout enforcement and auto-grading.
     *
     * @param  array<int|string, mixed>  $answers  [question_id => answer]
     */
    public function submitQuizAttempt(int $attemptId, array $answers): QuizAttempt
    {
        /** @var QuizAttempt $attempt */
        $attempt = QuizAttempt::query()->withoutSchoolScope()->with('quiz.questions')->findOrFail($attemptId);

        if ($attempt->status !== 'in_progress') {
            return $attempt;
        }

        $deadline = $attempt->started_at->copy()->addMinutes((int) $attempt->quiz->duration_minutes);
        $isTimeout = now()->gt($deadline);
        $remaining = $isTimeout ? 0 : $this->getServerRemainingSeconds($attempt);

        $attempt->update([
            'answers' => $answers,
            'submitted_at' => now(),
            'time_remaining_seconds' => $remaining,
            'status' => $isTimeout ? 'timeout' : 'submitted',
        ]);

        return $this->autoGradeQuiz($attempt->getKey(), $isTimeout);
    }

    /**
     * Auto-grade MCQ and True/False questions; keep short_answer for manual review.
     */
    public function autoGradeQuiz(int $attemptId, bool $preserveTimeout = false): QuizAttempt
    {
        /** @var QuizAttempt $attempt */
        $attempt = QuizAttempt::query()->withoutSchoolScope()->with('quiz.questions')->findOrFail($attemptId);

        $answers = (array) ($attempt->answers ?? []);
        $earned = 0.0;
        $hasShortAnswer = false;

        foreach ($attempt->quiz->questions as $question) {
            if ($question->type === 'short_answer') {
                $hasShortAnswer = true;

                continue;
            }

            $given = $answers[$question->getKey()] ?? $answers[(string) $question->getKey()] ?? null;
            if ($given !== null && strcasecmp(trim((string) $given), trim((string) $question->correct_answer)) === 0) {
                $earned += (float) $question->marks;
            }
        }

        $status = $preserveTimeout || $attempt->status === 'timeout'
            ? 'timeout'
            : ($hasShortAnswer ? 'submitted' : 'graded');

        $attempt->update([
            'score' => round($earned, 2),
            'status' => $status,
        ]);

        return $attempt->refresh();
    }

    /**
     * @return Collection<int, Assignment>
     */
    public function getStudentAssignments(int $studentId): Collection
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        return Assignment::query()
            ->forSchool($student->school_id)
            ->with([
                'subject',
                'teacher',
                'submissions' => fn ($q) => $q->where('student_id', $student->getKey()),
            ])
            ->where('class_id', $student->class_id)
            ->where('is_published', true)
            ->orderBy('due_date')
            ->get();
    }

    /**
     * @return Collection<int, Lesson>
     */
    public function getLessonsForClass(int $classId, ?int $subjectId = null): Collection
    {
        return Lesson::query()
            ->with(['subject', 'teacher'])
            ->where('class_id', $classId)
            ->where('is_published', true)
            ->when($subjectId !== null, fn ($q) => $q->where('subject_id', $subjectId))
            ->orderBy('subject_id')
            ->orderBy('order')
            ->get();
    }
}
