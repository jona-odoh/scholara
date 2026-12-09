<?php

namespace App\Modules\Transport\Providers;

use Illuminate\Support\ServiceProvider;

class TransportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // TransportService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        // Migrations and views are loaded by ModuleServiceProvider.
    }
}
