<?php

use App\Modules\Portal\Http\Controllers\PortalActionController;
use App\Modules\Portal\Http\Controllers\PortalAuthController;
use App\Modules\Portal\Livewire\AnnouncementsPage;
use App\Modules\Portal\Livewire\AssignmentsPage;
use App\Modules\Portal\Livewire\AttendancePage;
use App\Modules\Portal\Livewire\ChildrenPage;
use App\Modules\Portal\Livewire\DashboardPage;
use App\Modules\Portal\Livewire\FeesPage;
use App\Modules\Portal\Livewire\LessonsPage;
use App\Modules\Portal\Livewire\LibraryPage;
use App\Modules\Portal\Livewire\MessagesPage;
use App\Modules\Portal\Livewire\ProfilePage;
use App\Modules\Portal\Livewire\QuizzesPage;
use App\Modules\Portal\Livewire\ResultsPage;
use App\Modules\Portal\Livewire\TakeQuizPage;
use App\Modules\Portal\Livewire\TimetablePage;
use Illuminate\Support\Facades\Route;

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth', 'portal.role'])->group(function (): void {
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', DashboardPage::class)->name('dashboard');
        Route::get('/children', ChildrenPage::class)->name('children');
        Route::get('/children/{student}/switch', [PortalActionController::class, 'switchChild'])->name('children.switch');
        Route::get('/attendance', AttendancePage::class)->name('attendance');
        Route::get('/fees', FeesPage::class)->name('fees');
        Route::post('/fees/pay', [PortalActionController::class, 'payFee'])->name('fees.pay');
        Route::get('/fees/callback', [PortalActionController::class, 'payCallback'])->name('fees.callback');
        Route::get('/receipts/{payment}/download', [PortalActionController::class, 'downloadReceipt'])->name('receipts.download');
        Route::get('/results', ResultsPage::class)->name('results');
        Route::get('/report-card/{reportCard}/download', [PortalActionController::class, 'downloadReportCard'])->name('report-card.download');
        Route::get('/timetable', TimetablePage::class)->name('timetable');
        Route::get('/lessons', LessonsPage::class)->name('lessons');
        Route::get('/library', LibraryPage::class)->name('library');
        Route::get('/assignments', AssignmentsPage::class)->name('assignments');
        Route::get('/quizzes', QuizzesPage::class)->name('quizzes');
        Route::get('/quizzes/{quiz}/take', TakeQuizPage::class)->name('quizzes.take');
        Route::get('/announcements', AnnouncementsPage::class)->name('announcements');
        Route::get('/messages', MessagesPage::class)->name('messages');
        Route::get('/profile', ProfilePage::class)->name('profile');
        Route::post('/notifications/{id}/read', [PortalActionController::class, 'markNotificationRead'])->name('notifications.read');
    });
});
