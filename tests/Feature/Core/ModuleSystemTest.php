<?php

use App\Providers\ModuleServiceProvider;

it('registers ModuleServiceProvider in bootstrap/providers.php without Laravel 12 Kernel', function (): void {
    $providers = require base_path('bootstrap/providers.php');

    expect($providers)->toContain(ModuleServiceProvider::class)
        ->and(file_exists(app_path('Http/Kernel.php')))->toBeFalse();
});

it('enables Core, Admission, Academics, Finance, and Attendance modules by default in config/scholara.php', function (): void {
    expect(ModuleServiceProvider::enabledModules())->toBe(['Core', 'Admission', 'Academics', 'Finance', 'Attendance'])
        ->and(ModuleServiceProvider::isModuleEnabled('Core'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Admission'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Academics'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Finance'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Attendance'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Exams'))->toBeFalse();
});

it('respects dynamic module toggling via config/scholara.php', function (): void {
    config()->set('scholara.modules.Exams', true);

    expect(ModuleServiceProvider::enabledModules())->toBe(['Core', 'Admission', 'Academics', 'Exams', 'Finance', 'Attendance'])
        ->and(ModuleServiceProvider::isModuleEnabled('Exams'))->toBeTrue();
});
