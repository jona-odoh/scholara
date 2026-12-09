<?php

use App\Providers\ModuleServiceProvider;

it('registers ModuleServiceProvider in bootstrap/providers.php without Laravel 12 Kernel', function (): void {
    $providers = require base_path('bootstrap/providers.php');

    expect($providers)->toContain(ModuleServiceProvider::class)
        ->and(file_exists(app_path('Http/Kernel.php')))->toBeFalse();
});

it('enables only the Core module by default in config/scholara.php', function (): void {
    expect(ModuleServiceProvider::enabledModules())->toBe(['Core'])
        ->and(ModuleServiceProvider::isModuleEnabled('Core'))->toBeTrue()
        ->and(ModuleServiceProvider::isModuleEnabled('Admission'))->toBeFalse()
        ->and(ModuleServiceProvider::isModuleEnabled('Finance'))->toBeFalse();
});

it('respects dynamic module toggling via config/scholara.php', function (): void {
    config()->set('scholara.modules.Academics', true);

    expect(ModuleServiceProvider::enabledModules())->toBe(['Core', 'Academics'])
        ->and(ModuleServiceProvider::isModuleEnabled('Academics'))->toBeTrue();
});
