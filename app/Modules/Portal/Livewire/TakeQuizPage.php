<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\ELearning\Models\Quiz;
use App\Modules\ELearning\Models\QuizAttempt;
use App\Modules\ELearning\Services\ELearningService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('CBT Quiz')]
class TakeQuizPage extends Component
{
    public int $quizId;

    public ?int $attemptId = null;

    /** @var array<int, string> */
    public array $answers = [];

    public int $remainingSeconds = 0;

    public bool $isCompleted = false;

    public ?float $finalScore = null;

    public int $totalMarks = 0;

    public string $attemptStatus = 'in_progress';

    public function mount(int $quiz, PortalContextService $portalContext, ELearningService $eLearningService): void
    {
        $this->quizId = $quiz;

        /** @var User $user */
        $user = Auth::user();
        $child = $portalContext->getActiveChild($user);
        abort_if($child === null, 403);

        $quizModel = Quiz::query()->forSchool((int) $user->school_id)->findOrFail($quiz);
        abort_unless((int) $quizModel->class_id === (int) $child->class_id, 403);

        $attempt = QuizAttempt::query()
            ->forSchool((int) $user->school_id)
            ->where('quiz_id', $quizModel->getKey())
            ->where('student_id', $child->getKey())
            ->first();

        if ($attempt === null) {
            $attempt = $eLearningService->startQuizAttempt($quizModel->getKey(), $child->getKey());
        }

        $this->attemptId = $attempt->getKey();
        $this->totalMarks = (int) $attempt->total_marks;
        $this->answers = (array) ($attempt->answers ?? []);
        $this->attemptStatus = $attempt->status;

        if ($attempt->status !== 'in_progress') {
            $this->isCompleted = true;
            $this->finalScore = $attempt->score !== null ? (float) $attempt->score : null;
            $this->remainingSeconds = 0;

            return;
        }

        $this->remainingSeconds = $eLearningService->getServerRemainingSeconds($attempt);
        if ($this->remainingSeconds <= 0) {
            $this->submitQuiz($eLearningService);
        }
    }

    public function tickTimer(ELearningService $eLearningService): void
    {
        if ($this->isCompleted || $this->attemptId === null) {
            return;
        }

        $attempt = QuizAttempt::query()->find($this->attemptId);
        if ($attempt === null || $attempt->status !== 'in_progress') {
            $this->isCompleted = true;

            return;
        }

        $this->remainingSeconds = $eLearningService->getServerRemainingSeconds($attempt);
        if ($this->remainingSeconds <= 0) {
            $this->submitQuiz($eLearningService);
        }
    }

    public function submitQuiz(ELearningService $eLearningService): void
    {
        if ($this->attemptId === null || $this->isCompleted) {
            return;
        }

        $attempt = $eLearningService->submitQuizAttempt($this->attemptId, $this->answers);
        $this->isCompleted = true;
        $this->finalScore = $attempt->score !== null ? (float) $attempt->score : null;
        $this->attemptStatus = $attempt->status;
        $this->remainingSeconds = 0;
    }

    public function render(): View
    {
        $quiz = Quiz::query()->with('questions', 'subject')->findOrFail($this->quizId);

        return view('portal::livewire.take-quiz', [
            'quiz' => $quiz,
        ]);
    }
}
