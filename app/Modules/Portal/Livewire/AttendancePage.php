<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\Term;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Attendance')]
class AttendancePage extends Component
{
    public ?int $termId = null;

    public string $month = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->termId = Term::query()->forSchool((int) $user->school_id)->where('is_current', true)->value('id')
            ?? Term::query()->forSchool((int) $user->school_id)->latest('id')->value('id');
    }

    public function render(PortalContextService $portalContext, AttendanceService $attendanceService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $requestedChild = request()->filled('child') ? request()->integer('child') : null;
        $child = $portalContext->getActiveChild($user, $requestedChild);

        $terms = Term::query()->forSchool($schoolId)->orderByDesc('starts_at')->get();

        $records = collect();
        $percentage = 100.0;

        if ($child !== null) {
            $query = Attendance::query()
                ->forSchool($schoolId)
                ->with('schoolClass')
                ->where('student_id', $child->getKey())
                ->when($this->termId, fn ($q) => $q->where('term_id', $this->termId))
                ->when($this->month !== '', fn ($q) => $q->where('date', 'like', "{$this->month}%"))
                ->orderByDesc('date');

            $records = $query->get();

            if ($this->termId !== null) {
                $percentage = $attendanceService->getAttendancePercentage($child->getKey(), $this->termId);
            }
        }

        return view('portal::livewire.attendance', [
            'child' => $child,
            'terms' => $terms,
            'records' => $records,
            'percentage' => $percentage,
        ]);
    }
}
