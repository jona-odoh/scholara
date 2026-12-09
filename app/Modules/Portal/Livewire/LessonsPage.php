<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Services\ELearningService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Lessons')]
class LessonsPage extends Component
{
    public ?int $selectedLessonId = null;

    public function selectLesson(int $lessonId): void
    {
        $this->selectedLessonId = $lessonId;
    }

    public function render(PortalContextService $portalContext, ELearningService $eLearningService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $child = $portalContext->getActiveChild($user);

        $lessons = ($child !== null && $child->class_id !== null)
            ? $eLearningService->getLessonsForClass((int) $child->class_id)
            : collect();

        $grouped = $lessons->groupBy(fn (Lesson $l): string => $l->subject?->name ?? 'General');
        $selectedLesson = $this->selectedLessonId !== null
            ? $lessons->firstWhere('id', $this->selectedLessonId)
            : $lessons->first();

        return view('portal::livewire.lessons', [
            'child' => $child,
            'grouped' => $grouped,
            'selectedLesson' => $selectedLesson,
        ]);
    }
}
