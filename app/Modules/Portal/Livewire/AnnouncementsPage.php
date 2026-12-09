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
#[Title('Announcements')]
class AnnouncementsPage extends Component
{
    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $child = $portalContext->getActiveChild($user);
        $announcements = $portalContext->getAnnouncementsForUser($user, $child);

        return view('portal::livewire.announcements', [
            'announcements' => $announcements,
        ]);
    }
}
