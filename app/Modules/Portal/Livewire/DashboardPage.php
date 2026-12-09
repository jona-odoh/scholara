<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Dashboard')]
class DashboardPage extends Component
{
    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $requestedChild = request()->filled('child') ? request()->integer('child') : null;
        $child = $portalContext->getActiveChild($user, $requestedChild);
        $data = $portalContext->getDashboardData($user, $child);

        return view('portal::livewire.dashboard', [
            'user' => $user,
            'isParent' => $portalContext->isParent($user),
            'child' => $child,
            'data' => $data,
        ]);
    }
}
