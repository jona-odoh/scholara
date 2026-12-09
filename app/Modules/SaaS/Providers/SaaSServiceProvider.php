<?php

namespace App\Modules\SaaS\Providers;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\SaaS\Livewire\RegisterSchoolWizard;
use App\Modules\SaaS\Services\SaaSService;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class SaaSServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // SaaS Services are auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        Livewire::component('saas.register-school-wizard', RegisterSchoolWizard::class);

        // Part A: Ensure isolated school folders whenever a new School is created
        School::created(function (School $school): void {
            app(SchoolStorageService::class)->ensureSchoolFolders((int) $school->getKey());
        });

        // Part B: Enforce SaaS student quota whenever a school has an active/trialing subscription
        Student::creating(function (Student $student): void {
            if ($student->school_id !== null) {
                app(SaaSService::class)->enforceQuota((int) $student->school_id, 'students');
            }
        });
    }
}
