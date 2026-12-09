<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\ELearning\Services\ELearningService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('portal::layouts.portal')]
#[Title('Assignments')]
class AssignmentsPage extends Component
{
    use WithFileUploads;

    /** @var array<int, string> */
    public array $textAnswers = [];

    /** @var array<int, mixed> */
    public array $files = [];

    public function submitWork(
        int $assignmentId,
        PortalContextService $portalContext,
        ELearningService $eLearningService,
    ): void {
        /** @var User $user */
        $user = Auth::user();
        $child = $portalContext->getActiveChild($user);

        if ($child === null) {
            return;
        }

        $eLearningService->submitAssignment(
            studentId: $child->getKey(),
            assignmentId: $assignmentId,
            file: $this->files[$assignmentId] ?? null,
            textAnswer: $this->textAnswers[$assignmentId] ?? null,
        );

        unset($this->textAnswers[$assignmentId], $this->files[$assignmentId]);
        session()->flash('portal_success', 'Assignment submitted successfully!');
    }

    public function render(PortalContextService $portalContext, ELearningService $eLearningService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $child = $portalContext->getActiveChild($user);

        $assignments = $child !== null
            ? $eLearningService->getStudentAssignments($child->getKey())
            : collect();

        return view('portal::livewire.assignments', [
            'child' => $child,
            'assignments' => $assignments,
        ]);
    }
}
