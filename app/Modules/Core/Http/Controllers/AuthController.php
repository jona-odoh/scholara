<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
    ) {}

    public function showLoginForm(): View
    {
        return view('core::auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->authService->login(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'user' => $user,
                'school_id' => $user->school_id,
            ]);
        }

        return redirect()->intended(route('core.dashboard'));
    }

    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $this->authService->logout();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Logged out successfully.']);
        }

        return redirect()->route('login');
    }
}
