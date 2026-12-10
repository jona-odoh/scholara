<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;

it('registers all legacy sidebar categories as Filament navigation groups and resources for admin', function (): void {
    $school = School::factory()->create();
    Role::findOrCreate('admin', 'web');

    $admin = User::factory()->forSchool($school)->create(['is_super_admin' => true]);
    app(TenantContext::class)->setSchoolId($school->id);
    $this->actingAs($admin);

    $panel = Filament::getPanel('admin');
    $groups = collect($panel->getNavigationGroups())
        ->map(fn ($g) => is_string($g) ? $g : $g->getLabel())
        ->all();

    foreach ([
        'Main',
        'Administration',
        'Academics',
        'Students',
        'Exams',
        'Finance',
        'Campus',
        'Communication',
        'Reports',
        'My Account',
    ] as $requiredGroup) {
        expect($groups)->toContain($requiredGroup);
    }

    $resources = $panel->getResources();
    $pages = $panel->getPages();

    expect($resources)->toContain(\App\Modules\Parity\Filament\Resources\SectionResource::class)
        ->and($resources)->toContain(\App\Modules\Parity\Filament\Resources\LiveClassResource::class)
        ->and($resources)->toContain(\App\Modules\Parity\Filament\Resources\GalleryResource::class)
        ->and($resources)->toContain(\App\Modules\Parity\Filament\Resources\FrontendPageResource::class)
        ->and($pages)->toContain(\App\Modules\Parity\Filament\Pages\MasterBroadsheetPage::class)
        ->and($pages)->toContain(\App\Modules\Parity\Filament\Pages\ReportsHubPage::class)
        ->and($pages)->toContain(\App\Modules\Parity\Filament\Pages\TwoFactorSettingsPage::class);
});
