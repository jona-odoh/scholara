<?php

use App\Modules\Parity\Http\Controllers\ParityWebController;
use Illuminate\Support\Facades\Route;

// Google OAuth routes
Route::get('/oauth/google', [ParityWebController::class, 'redirectToGoogle'])->name('oauth.google');
Route::get('/oauth/google/callback', [ParityWebController::class, 'handleGoogleCallback'])->name('oauth.google.callback');

// 2FA verification routes (throttled 5/min)
Route::middleware(['auth', 'throttle:5,1'])->group(function (): void {
    Route::get('/2fa/challenge', [ParityWebController::class, 'showTwoFactorForm'])->name('2fa.challenge');
    Route::post('/2fa/verify', [ParityWebController::class, 'verifyTwoFactor'])->name('2fa.verify');
});

// Public School CMS, Galleries & Newsletter routes
$slugConstraint = '^(?!admin|portal|api|results|admissions|register-school|cron|saas|up|livewire|storage|oauth|2fa)[A-Za-z0-9\-]+$';

Route::get('/{school_slug}/galleries', [ParityWebController::class, 'galleries'])
    ->where('school_slug', $slugConstraint)
    ->name('school.galleries');

Route::get('/{school_slug}/galleries/{id}', [ParityWebController::class, 'showGallery'])
    ->where('school_slug', $slugConstraint)
    ->name('school.galleries.show');

Route::get('/{school_slug}/page/{slug}', [ParityWebController::class, 'showPage'])
    ->where('school_slug', $slugConstraint)
    ->name('school.page');

Route::post('/{school_slug}/newsletter', [ParityWebController::class, 'subscribeNewsletter'])
    ->where('school_slug', $slugConstraint)
    ->name('school.newsletter');
