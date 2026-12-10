<?php

namespace App\Modules\Parity\Providers;

use App\Modules\Parity\Http\Controllers\ParityWebController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ParityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Parity Services are auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        // Secure authenticated file download endpoint (never exposes raw storage path)
        Route::middleware(['api', 'auth:sanctum'])
            ->get('/api/files/{id}/download', [ParityWebController::class, 'downloadSecureFile'])
            ->name('api.files.download');
    }
}
