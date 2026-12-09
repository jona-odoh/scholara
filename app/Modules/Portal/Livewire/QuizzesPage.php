<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\ELearning\Models\Quiz;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('CBT & Quizzes')]
class QuizzesPage extends Component
{
    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $child = $portalContext->getActiveChild($user);

        $quizzes = ($child !== null && $child->class_id !== null)
            ? Quiz::query()
                ->forSchool($schoolId)
                ->with([
                    'subject',
                    'attempts' => fn ($q) => $q->where('student_id', $child->getKey()),
                ])
                ->withCount('questions')
                ->where('class_id', $child->class_id)
                ->where('is_published', true)
                ->latest()
                ->get()
            : collect();

        return view('portal::livewire.quizzes', [
            'child' => $child,
            'quizzes' => $quizzes,
        ]);
    }
}
