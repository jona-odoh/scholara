<?php

namespace App\Modules\API\Providers;

use App\Modules\API\Http\Middleware\ApiTenantAndLogMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class APIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // MobileApiService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        Route::middleware(['api', ApiTenantAndLogMiddleware::class])
            ->prefix('api/v1')
            ->name('api.v1.')
            ->group(app_path('Modules/API/Routes/v1.php'));
    }
}
