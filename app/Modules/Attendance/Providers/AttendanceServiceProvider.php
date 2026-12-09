<?php

namespace App\Modules\Attendance\Providers;

use App\Modules\Attendance\Contracts\CommunicationInterface;
use App\Modules\Attendance\Http\Controllers\AttendanceController;
use App\Modules\Attendance\Models\Leave;
use App\Modules\Attendance\Policies\LeavePolicy;
use App\Modules\Attendance\Services\NotificationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AttendanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommunicationInterface::class, NotificationService::class);
    }

    public function boot(): void
    {
        Gate::policy(Leave::class, LeavePolicy::class);

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api/v1/attendance')
            ->name('api.v1.attendance.')
            ->group(function (): void {
                Route::post('/scan', [AttendanceController::class, 'scan'])->name('scan');
            });
    }
}
