<?php

namespace App\Modules\ELearning\Providers;

use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Models\Submission;
use App\Modules\ELearning\Policies\LessonPolicy;
use App\Modules\ELearning\Policies\SubmissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ELearningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ELearningService is auto-resolved via Laravel container DI.
    }

    public function boot(): void
    {
        Gate::policy(Lesson::class, LessonPolicy::class);
        Gate::policy(Submission::class, SubmissionPolicy::class);
    }
}
