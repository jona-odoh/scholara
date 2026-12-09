<?php

namespace App\Modules\HR\Providers;

use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Policies\PayrollPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class HRServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // HR services are auto-resolved via Laravel container DI.
    }

    public function boot(): void
    {
        Gate::policy(Payroll::class, PayrollPolicy::class);
    }
}
