<?php

use App\Providers\ModuleServiceProvider;

it('registers ModuleServiceProvider in bootstrap/providers.php without Laravel 12 Kernel', function (): void {
    $providers = require base_path('bootstrap/providers.php');

    expect($providers)->toContain(ModuleServiceProvider::class)
        ->and(file_exists(app_path('Http/Kernel.php')))->toBeFalse();
});

it('enables Core, Admission, Academics, Exams, Finance, Attendance, Communication, Portal, HR, and ELearning modules by default in config/scholara.php', function (): void {
    expect(ModuleServiceProvider::enabledModules())->toBe(['Core', 'Admission', 'Academics', 'Exams', 'Finance', 'Attendance', 'Communication', 'Portal', 'HR', 'ELearning'])
        ->and(ModuleServiceProvider::isModuleEnabled('Core'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Admission'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Academics'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Exams'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Finance'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Attendance'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Communication'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Portal'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('HR'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('ELearning'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Operations'))->toBeFalse();
});

it('respects dynamic module toggling via config/scholara.php', function (): void {
    config()->set('scholara.modules.Operations', true);

    expect(ModuleServiceProvider::enabledModules())->toBe(['Core', 'Admission', 'Academics', 'Exams', 'Finance', 'Attendance', 'Communication', 'Portal', 'HR', 'ELearning', 'Operations'])
        ->and(ModuleServiceProvider::isModuleEnabled('Operations'))->toBeTrue();
});
