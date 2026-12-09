<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\Term;
use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use App\Modules\Timetable\Services\TimetableService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Weekly Timetable')]
class TimetablePage extends Component
{
    public function render(PortalContextService $portalContext, TimetableService $timetableService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $child = $portalContext->getActiveChild($user);
        $currentTerm = Term::query()->forSchool($schoolId)->where('is_current', true)->first();

        $days = [
            'mon' => 'Monday',
            'tue' => 'Tuesday',
            'wed' => 'Wednesday',
            'thu' => 'Thursday',
            'fri' => 'Friday',
        ];
        $grouped = [];

        if ($child !== null && $child->class_id !== null) {
            $grouped = $timetableService->getTimetableForClass((int) $child->class_id, $schoolId);
        }

        return view('portal::livewire.timetable', [
            'child' => $child,
            'term' => $currentTerm,
            'days' => $days,
            'grouped' => $grouped,
        ]);
    }
}
