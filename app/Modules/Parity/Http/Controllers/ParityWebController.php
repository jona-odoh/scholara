<?php

namespace App\Modules\Parity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\School;
use App\Modules\Parity\Models\FrontendPage;
use App\Modules\Parity\Models\Gallery;
use App\Modules\Parity\Models\NewsletterSubscriber;
use App\Modules\Parity\Services\GoogleOAuthService;
use App\Modules\Parity\Services\SecureFileService;
use App\Modules\Parity\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParityWebController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        $clientId = (string) config('services.google.client_id', '');
        $redirect = url((string) config('services.google.redirect', '/oauth/google/callback'));

        $url = 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirect,
            'response_type' => 'code',
            'scope' => 'openid email profile',
        ]);

        return redirect()->away($url);
    }

    public function handleGoogleCallback(Request $request, GoogleOAuthService $oauthService): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'google_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'name' => ['required', 'string'],
        ]);

        $user = $oauthService->findOrCreateUser(
            googleId: (string) $validated['google_id'],
            email: (string) $validated['email'],
            name: (string) $validated['name'],
        );

        Auth::login($user);

        if ($request->expectsJson()) {
            return response()->json(['user_id' => $user->id, 'email' => $user->email]);
        }

        return redirect('/portal/dashboard');
    }

    public function showTwoFactorForm(): JsonResponse
    {
        return response()->json(['message' => 'Enter the 6-digit verification code sent to your email.']);
    }

    public function verifyTwoFactor(Request $request, TwoFactorService $twoFactorService): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if (! $twoFactorService->verifyCode($request->user(), (string) $validated['code'])) {
            return response()->json(['message' => 'Invalid or expired 2FA code.'], 422);
        }

        $request->session()->put('scholara.2fa_verified', true);

        return response()->json(['verified' => true]);
    }

    public function downloadSecureFile(Request $request, int $id, SecureFileService $secureFileService): StreamedResponse
    {
        $file = $secureFileService->authorizeFile($request->user(), $id);
        $fullPath = storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $file->path));

        abort_unless(File::isFile($fullPath), 404, 'File not found.');

        return response()->streamDownload(function () use ($fullPath): void {
            readfile($fullPath);
        }, $file->file_name);
    }

    public function galleries(string $school_slug): JsonResponse
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();
        $galleries = Gallery::query()->forSchool($school->id)->where('is_public', true)->withCount('images')->get();

        return response()->json(['school' => $school->name, 'galleries' => $galleries]);
    }

    public function showGallery(string $school_slug, int $id): JsonResponse
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();
        $gallery = Gallery::query()->forSchool($school->id)->where('is_public', true)->with('images')->findOrFail($id);

        return response()->json(['school' => $school->name, 'gallery' => $gallery]);
    }

    public function showPage(string $school_slug, string $slug): JsonResponse
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();
        $page = FrontendPage::query()->forSchool($school->id)->where('slug', $slug)->where('is_public', true)->firstOrFail();

        return response()->json(['school' => $school->name, 'page' => $page]);
    }

    public function subscribeNewsletter(Request $request, string $school_slug): JsonResponse
    {
        $school = School::query()->where('slug', $school_slug)->where('is_active', true)->firstOrFail();
        $validated = $request->validate(['email' => ['required', 'email']]);

        $sub = NewsletterSubscriber::query()->forSchool($school->id)->updateOrCreate(
            ['school_id' => $school->id, 'email' => strtolower($validated['email'])],
            ['status' => 'active'],
        );

        return response()->json(['subscribed' => true, 'email' => $sub->email], 201);
    }
}
