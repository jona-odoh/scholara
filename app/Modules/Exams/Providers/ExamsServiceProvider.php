<?php

namespace App\Modules\Exams\Providers;

use App\Modules\Exams\Models\Assessment;
use App\Modules\Exams\Models\Result;
use App\Modules\Exams\Policies\AssessmentPolicy;
use App\Modules\Exams\Policies\ResultPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ExamsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Exams services are auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(Result::class, ResultPolicy::class);
    }
}
