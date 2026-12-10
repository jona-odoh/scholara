<?php

use App\Modules\Core\Database\Seeders\RolesSeeder;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Filament\Pages\SaaSAnalyticsPage;
use App\Modules\SaaS\Filament\Resources\SaaSPlanResource;
use Filament\Facades\Filament;

it('enforces sidebar dropdown groups and role-based access across all 9 roles', function (): void {
    $school = School::factory()->create();
    (new RolesSeeder)->run();

    $panel = Filament::getPanel('admin');
    $groups = collect($panel->getNavigationGroups())
        ->map(fn ($g) => is_string($g) ? $g : $g->getLabel())
        ->all();

    foreach ([
        'SaaS Platform',
        'School Setup',
        'Administration',
        'Academics',
        'Students',
        'Attendance',
        'Assignments',
        'Cards & Certificates',
        'Examinations',
        'Finance',
        'Payroll',
        'HR & Leave',
        'Library',
        'Hostel',
        'Transport',
        'Front Office',
        'Communication',
        'Website CMS',
        'Reports',
        'My Account',
    ] as $dropdown) {
        expect($groups)->toContain($dropdown);
    }

    // Super Admin CAN access SaaS Platform dropdown resources
    $superAdmin = User::factory()->create(['school_id' => null, 'is_super_admin' => true]);
    $this->actingAs($superAdmin);
    expect(SaaSPlanResource::canAccess())->toBeTrue()
        ->and(SaaSAnalyticsPage::canAccess())->toBeTrue();

    // All other 8 roles CANNOT access SaaS Platform dropdown
    foreach (['school_admin', 'teacher', 'student', 'guardian', 'bursar', 'librarian', 'receptionist', 'staff'] as $roleName) {
        $user = User::factory()->forSchool($school)->create(['is_super_admin' => false]);
        app(TenantContext::class)->runFor($school->id, fn () => $user->assignRole($roleName));
        $this->actingAs($user);

        expect(SaaSPlanResource::canAccess())->toBeFalse("Role {$roleName} should not access SaaSPlanResource")
            ->and(SaaSAnalyticsPage::canAccess())->toBeFalse("Role {$roleName} should not access SaaSAnalyticsPage");
    }
});
