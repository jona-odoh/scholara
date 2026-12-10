<?php

use App\Providers\ModuleServiceProvider;

it('registers ModuleServiceProvider in bootstrap/providers.php without Laravel 12 Kernel', function (): void {
    $providers = require base_path('bootstrap/providers.php');

    expect($providers)->toContain(ModuleServiceProvider::class)
        ->and(file_exists(app_path('Http/Kernel.php')))->toBeFalse();
});

it('enables Core, Admission, Academics, Exams, Finance, Attendance, Communication, Portal, HR, ELearning, Timetable, Library, Transport, Hostel, AI, API, Universal, SaaS, and Parity modules by default in config/scholara.php', function (): void {
    expect(ModuleServiceProvider::enabledModules())->toBe([
        'Core', 'Admission', 'Academics', 'Exams', 'Finance', 'Attendance', 'Communication', 'Portal', 'HR', 'ELearning',
        'Timetable', 'Library', 'Transport', 'Hostel', 'AI', 'API', 'Universal', 'SaaS', 'Parity',
    ])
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
        ->and(ModuleServiceProvider::isModuleEnabled('Timetable'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Library'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Transport'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Hostel'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('AI'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('API'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Universal'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('SaaS'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Parity'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Operations'))->toBeFalse();
});

it('respects dynamic module toggling via config/scholara.php', function (): void {
    config()->set('scholara.modules.Operations', true);

    expect(ModuleServiceProvider::enabledModules())->toBe([
        'Core', 'Admission', 'Academics', 'Exams', 'Finance', 'Attendance', 'Communication', 'Portal', 'HR', 'ELearning',
        'Timetable', 'Library', 'Transport', 'Hostel', 'AI', 'API', 'Universal', 'SaaS', 'Parity', 'Operations',
    ])
        ->and(ModuleServiceProvider::isModuleEnabled('Operations'))->toBeTrue();
});
