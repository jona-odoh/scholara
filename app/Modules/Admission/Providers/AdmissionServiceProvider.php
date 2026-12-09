<?php

namespace App\Modules\Admission\Providers;

use App\Modules\Admission\Http\Controllers\AdmissionController;
use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Policies\ApplicationPolicy;
use App\Modules\Admission\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AdmissionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Admission services are auto-resolved via Laravel container DI.
    }

    public function boot(): void
    {
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);

        Route::middleware('api')
            ->prefix('api/v1/admissions')
            ->name('api.v1.admissions.')
            ->group(function (): void {
                Route::post('/apply', [AdmissionController::class, 'store'])->name('apply');
            });
    }
}
