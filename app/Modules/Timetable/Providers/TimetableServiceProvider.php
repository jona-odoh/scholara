<?php

namespace App\Modules\Timetable\Providers;

use Illuminate\Support\ServiceProvider;

class TimetableServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // TimetableService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        // Migrations and views are loaded by ModuleServiceProvider.
    }
}
