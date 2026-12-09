<?php

namespace App\Modules\Academics\Providers;

use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Academics\Policies\LessonPlanPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AcademicsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Academics services are auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        Gate::policy(LessonPlan::class, LessonPlanPolicy::class);
    }
}
