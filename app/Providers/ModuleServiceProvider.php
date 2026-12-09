<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register enabled module service providers.
     */
    public function register(): void
    {
        foreach ($this->enabledModules() as $module) {
            $providerClass = "App\\Modules\\{$module}\\Providers\\{$module}ServiceProvider";

            if (class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }

    /**
     * Bootstrap enabled modules (migrations, routes, views).
     */
    public function boot(): void
    {
        foreach ($this->enabledModules() as $module) {
            $modulePath = app_path("Modules/{$module}");

            if (! File::isDirectory($modulePath)) {
                continue;
            }

            $this->bootMigrations($modulePath);
            $this->bootViews($module, $modulePath);
            $this->bootRoutes($module, $modulePath);
        }
    }

    /**
     * Return all module names enabled in config/scholara.php.
     *
     * @return list<string>
     */
    public static function enabledModules(): array
    {
        $modules = config('scholara.modules', []);

        return array_values(array_keys(array_filter(
            $modules,
            static fn (mixed $enabled): bool => (bool) $enabled,
        )));
    }

    /**
     * Determine whether a specific module is enabled.
     */
    public static function isModuleEnabled(string $module): bool
    {
        return (bool) config("scholara.modules.{$module}", false);
    }

    protected function bootMigrations(string $modulePath): void
    {
        $migrationsPath = "{$modulePath}/Database/Migrations";

        if (File::isDirectory($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    protected function bootViews(string $module, string $modulePath): void
    {
        $viewsPath = "{$modulePath}/Views";

        if (File::isDirectory($viewsPath)) {
            $this->loadViewsFrom($viewsPath, strtolower($module));
        }
    }

    protected function bootRoutes(string $module, string $modulePath): void
    {
        $webRoutes = "{$modulePath}/Routes/web.php";
        if (File::isFile($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }

        $apiRoutes = "{$modulePath}/Routes/api.php";
        if (File::isFile($apiRoutes)) {
            Route::middleware('api')
                ->prefix('api/'.strtolower($module))
                ->name('api.'.strtolower($module).'.')
                ->group($apiRoutes);
        }
    }
}
