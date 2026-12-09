<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Result;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('My Children')]
class ChildrenPage extends Component
{
    public function selectChild(int $studentId, PortalContextService $portalContext): void
    {
        /** @var User $user */
        $user = Auth::user();
        $portalContext->setActiveChild($user, $studentId);

        $this->redirectRoute('portal.dashboard');
    }

    public function render(PortalContextService $portalContext, AttendanceService $attendanceService): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $currentTerm = Term::query()->forSchool($schoolId)->where('is_current', true)->first();
        $activeChild = $portalContext->getActiveChild($user);

        $children = $portalContext->getAccessibleChildren($user)->map(function (Student $student) use ($schoolId, $currentTerm, $attendanceService): array {
            $attendancePct = $currentTerm !== null
                ? $attendanceService->getAttendancePercentage($student->getKey(), $currentTerm->getKey())
                : 100.0;

            $avg = $currentTerm !== null
                ? Result::query()
                    ->forSchool($schoolId)
                    ->where('student_id', $student->getKey())
                    ->where('term_id', $currentTerm->getKey())
                    ->where('is_published', true)
                    ->avg('total')
                : null;

            return [
                'student' => $student,
                'attendance_percentage' => $attendancePct,
                'average' => $avg !== null ? round((float) $avg, 2) : null,
            ];
        });

        return view('portal::livewire.children', [
            'children' => $children,
            'activeChild' => $activeChild,
        ]);
    }
}
