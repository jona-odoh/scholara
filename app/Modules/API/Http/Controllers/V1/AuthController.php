<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\StudentResource;
use App\Modules\API\Services\MobileApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected MobileApiService $mobileApiService,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $payload = $this->mobileApiService->login(
            email: (string) $validated['email'],
            password: (string) $validated['password'],
            deviceName: (string) ($validated['device_name'] ?? 'mobile'),
        );

        return response()->json([
            'token' => $payload['token'],
            'role' => $payload['role'],
            'abilities' => $payload['abilities'],
            'user' => $payload['user'],
            'children' => StudentResource::collection($payload['children']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->mobileApiService->logout($request->user());

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $this->mobileApiService->forgotPassword((string) $validated['email']);

        return response()->json([
            'message' => 'If an account exists for that email, a password reset notice has been sent.',
        ]);
    }
}
