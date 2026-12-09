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
#[Title('My Profile')]
class ProfilePage extends Component
{
    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function updatePassword(PortalContextService $portalContext): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $portalContext->changePassword($user, $this->currentPassword, $this->newPassword);

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        session()->flash('portal_success', 'Password updated successfully.');
    }

    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('portal::livewire.profile', [
            'user' => $user,
            'children' => $portalContext->getAccessibleChildren($user),
            'isParent' => $portalContext->isParent($user),
        ]);
    }
}
