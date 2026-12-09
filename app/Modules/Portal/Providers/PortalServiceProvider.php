<?php

namespace App\Modules\Portal\Providers;

use App\Modules\Portal\Http\Middleware\EnsurePortalUser;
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
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class PortalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // PortalContextService is auto-resolved via Laravel DI.
    }

    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('portal.role', EnsurePortalUser::class);

        Livewire::component('portal.dashboard', DashboardPage::class);
        Livewire::component('portal.children', ChildrenPage::class);
        Livewire::component('portal.attendance', AttendancePage::class);
        Livewire::component('portal.fees', FeesPage::class);
        Livewire::component('portal.results', ResultsPage::class);
        Livewire::component('portal.timetable', TimetablePage::class);
        Livewire::component('portal.lessons', LessonsPage::class);
        Livewire::component('portal.library', LibraryPage::class);
        Livewire::component('portal.assignments', AssignmentsPage::class);
        Livewire::component('portal.quizzes', QuizzesPage::class);
        Livewire::component('portal.take-quiz', TakeQuizPage::class);
        Livewire::component('portal.announcements', AnnouncementsPage::class);
        Livewire::component('portal.messages', MessagesPage::class);
        Livewire::component('portal.profile', ProfilePage::class);
    }
}
