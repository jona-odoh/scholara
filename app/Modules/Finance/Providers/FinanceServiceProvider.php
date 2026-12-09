<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Http\Controllers\PaystackWebhookController;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Policies\PaymentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Finance services are auto-resolved via Laravel container DI.
    }

    public function boot(): void
    {
        Gate::policy(Payment::class, PaymentPolicy::class);

        Route::middleware('api')
            ->prefix('api/v1/finance')
            ->name('api.v1.finance.')
            ->group(function (): void {
                Route::post('/paystack/webhook', [PaystackWebhookController::class, 'handle'])
                    ->name('paystack.webhook');
            });
    }
}
