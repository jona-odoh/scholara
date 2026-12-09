<?php

use App\Modules\SaaS\Http\Controllers\SaaSController;
use App\Modules\SaaS\Livewire\RegisterSchoolWizard;
use Illuminate\Support\Facades\Route;

// Cron endpoint secured by CRON_TOKEN
Route::get('/cron/subscription_check', [SaaSController::class, 'cronSubscriptionCheck'])
    ->name('saas.cron.subscription-check');

// School Admin renewal & backup download
Route::middleware('auth')->group(function (): void {
    Route::post('/saas/renew', [SaaSController::class, 'renew'])->name('saas.renew');
    Route::get('/saas/backup/download', [SaaSController::class, 'downloadBackup'])->name('saas.backup.download');
    Route::get('/portal/id-card/{student}/download', [SaaSController::class, 'downloadStudentIdCard'])->name('portal.id-card.download');
});

// Self-service 3-step school registration wizard
Route::get('/register-school', RegisterSchoolWizard::class)->name('saas.register-school');

// Branded School Website CMS & Branded Portal Login (never matches reserved system prefixes)
$slugConstraint = '^(?!admin|portal|api|results|admissions|register-school|cron|saas|up|livewire|storage)[A-Za-z0-9\-]+$';

Route::get('/{school_slug}/portal/login', [SaaSController::class, 'brandedLogin'])
    ->where('school_slug', $slugConstraint)
    ->name('school.branded-login');

Route::post('/{school_slug}/contact', [SaaSController::class, 'submitContact'])
    ->where('school_slug', $slugConstraint)
    ->name('school.contact');

Route::get('/{school_slug}', [SaaSController::class, 'schoolLanding'])
    ->where('school_slug', $slugConstraint)
    ->name('school.landing');
