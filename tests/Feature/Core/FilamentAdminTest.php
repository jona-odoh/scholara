<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;

it('allows a platform super admin to access Filament v4 admin panel and Core resources', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get('/admin')
        ->assertSuccessful();

    $this->actingAs($superAdmin)
        ->get('/admin/schools')
        ->assertSuccessful();

    $this->actingAs($superAdmin)
        ->get('/admin/academic-years')
        ->assertSuccessful();

    $this->actingAs($superAdmin)
        ->get('/admin/users')
        ->assertSuccessful();
});

it('denies Filament v4 admin panel access to regular non-admin users', function (): void {
    $school = School::factory()->create();
    $regularUser = User::factory()->forSchool($school)->create([
        'is_super_admin' => false,
        'is_active' => true,
    ]);

    $this->actingAs($regularUser)
        ->get('/admin')
        ->assertForbidden();
});
