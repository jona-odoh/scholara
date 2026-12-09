<?php

namespace App\Modules\Communication\Providers;

use App\Modules\Attendance\Contracts\CommunicationInterface;
use App\Modules\Communication\Http\Controllers\NotificationController;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Policies\AnnouncementPolicy;
use App\Modules\Communication\Services\CommunicationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CommunicationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replace Attendance stub binding with real CommunicationService
        $this->app->bind(CommunicationInterface::class, CommunicationService::class);
    }

    public function boot(): void
    {
        Gate::policy(Announcement::class, AnnouncementPolicy::class);

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api/v1/notifications')
            ->name('api.v1.notifications.')
            ->group(function (): void {
                Route::get('/', [NotificationController::class, 'index'])->name('index');
                Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
                Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
            });
    }
}
