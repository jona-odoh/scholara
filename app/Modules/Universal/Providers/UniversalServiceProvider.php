<?php

namespace App\Modules\Universal\Providers;

use App\Modules\Universal\Models\IepPlan;
use App\Modules\Universal\Policies\IepPlanPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class UniversalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Universal Services are auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        Gate::policy(IepPlan::class, IepPlanPolicy::class);
    }
}
