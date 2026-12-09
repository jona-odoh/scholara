<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, static fn (): TenantContext => new TenantContext);
    }

    public function boot(): void
    {
        // Core module bindings and policies can be registered here.
    }
}
