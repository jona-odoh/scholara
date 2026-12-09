<?php

namespace App\Modules\Library\Providers;

use Illuminate\Support\ServiceProvider;

class LibraryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // LibraryService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        // Migrations and views are loaded by ModuleServiceProvider.
    }
}
