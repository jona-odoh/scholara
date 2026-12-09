<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\Term;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Weekly Timetable')]
class TimetablePage extends Component
{
    public function render(PortalContextService $portalContext, AcademicsService $academicsService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $child = $portalContext->getActiveChild($user);
        $currentTerm = Term::query()->forSchool($schoolId)->where('is_current', true)->first();

        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
        $grouped = [];

        if ($child !== null && $child->class_id !== null && $currentTerm !== null) {
            $slots = $academicsService->getTimetableForClass((int) $child->class_id, $currentTerm->getKey());
            foreach ($days as $day) {
                $grouped[$day] = $slots->where('day_of_week', $day)->sortBy('period')->values();
            }
        }

        return view('portal::livewire.timetable', [
            'child' => $child,
            'term' => $currentTerm,
            'days' => $days,
            'grouped' => $grouped,
        ]);
    }
}
