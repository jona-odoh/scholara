<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Fees & Invoices')]
class FeesPage extends Component
{
    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $requestedChild = request()->filled('child') ? request()->integer('child') : null;
        $child = $portalContext->getActiveChild($user, $requestedChild);

        $invoices = $child !== null
            ? Invoice::query()
                ->forSchool($schoolId)
                ->with(['term', 'payments' => fn ($q) => $q->where('status', 'verified')->latest()])
                ->where('student_id', $child->getKey())
                ->where('status', '!=', 'cancelled')
                ->latest()
                ->get()
            : collect();

        $hasOverdue = $invoices->contains(fn (Invoice $inv): bool => $inv->status === 'overdue');
        $totalBalanceKobo = (int) $invoices->sum('balance_kobo');

        return view('portal::livewire.fees', [
            'child' => $child,
            'isParent' => $portalContext->isParent($user),
            'invoices' => $invoices,
            'hasOverdue' => $hasOverdue,
            'totalBalanceKobo' => $totalBalanceKobo,
        ]);
    }
}
