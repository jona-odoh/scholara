<?php

namespace App\Modules\Hostel\Providers;

use Illuminate\Support\ServiceProvider;

class HostelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // HostelService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        // Migrations and views are loaded by ModuleServiceProvider.
    }
}
