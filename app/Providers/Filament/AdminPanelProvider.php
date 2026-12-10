<?php

namespace App\Providers\Filament;

use App\Modules\Core\Http\Middleware\SetSchoolContext;
use App\Providers\ModuleServiceProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\File;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Scholara')
            ->login()
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->navigationGroups([
                'Main',
                'SaaS Platform',
                'School Setup',
                'Administration',
                'Core',
                'Academics',
                'Students',
                'Admission',
                'Attendance',
                'Assignments',
                'Cards & Certificates',
                'Examinations',
                'Exams',
                'Timetable',
                'E-Learning',
                'Finance',
                'Payroll',
                'HR & Leave',
                'HR & Payroll',
                'Campus',
                'Library',
                'Hostel',
                'Transport',
                'Front Office',
                'Communication',
                'Website CMS',
                'Operations',
                'Reports',
                'AI & Analytics',
                'University',
                'Vocational',
                'Islamic',
                'Montessori',
                'Special Needs',
                'My Account',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SetSchoolContext::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        foreach (ModuleServiceProvider::enabledModules() as $module) {
            $resourcesPath = app_path("Modules/{$module}/Filament/Resources");
            if (File::isDirectory($resourcesPath)) {
                $panel->discoverResources(
                    in: $resourcesPath,
                    for: "App\\Modules\\{$module}\\Filament\\Resources",
                );
            }

            $pagesPath = app_path("Modules/{$module}/Filament/Pages");
            if (File::isDirectory($pagesPath)) {
                $panel->discoverPages(
                    in: $pagesPath,
                    for: "App\\Modules\\{$module}\\Filament\\Pages",
                );
            }

            $widgetsPath = app_path("Modules/{$module}/Filament/Widgets");
            if (File::isDirectory($widgetsPath)) {
                $panel->discoverWidgets(
                    in: $widgetsPath,
                    for: "App\\Modules\\{$module}\\Filament\\Widgets",
                );
            }
        }

        return $panel;
    }
}
