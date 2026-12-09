<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuthService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
        protected PortalContextService $portalContext,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null && ($this->portalContext->isParent($user) || $this->portalContext->isStudent($user))) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal::auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->login(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
        );

        if (! $this->portalContext->isParent($user) && ! $this->portalContext->isStudent($user)) {
            $this->authService->logout();

            throw ValidationException::withMessages([
                'email' => ['This portal is exclusively for Parents and Students.'],
            ]);
        }

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout();

        return redirect()->route('portal.login');
    }
}
