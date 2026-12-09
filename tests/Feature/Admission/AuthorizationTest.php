<?php

use App\Modules\Admission\Models\Application;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Gate;

it('prevents parents and teachers from admitting students while allowing school admins', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Crown Academy'],
        adminData: [
            'name' => 'Crown Admin',
            'email' => 'admin@crown.test',
            'password' => 'password123',
        ],
    );

    $application = Application::factory()->forSchool($school)->create();

    $parent = User::factory()->forSchool($school)->create();
    $teacher = User::factory()->forSchool($school)->create();
    $admin = User::query()->forSchool($school)->where('email', 'admin@crown.test')->first();

    app(TenantContext::class)->runFor($school->id, function () use ($parent, $teacher, $admin, $application): void {
        $parent->assignRole('parent');
        $teacher->assignRole('teacher');

        expect(Gate::forUser($parent)->allows('admit', $application))->toBeFalse()
            ->and(Gate::forUser($teacher)->allows('admit', $application))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('admit', $application))->toBeTrue();
    });

    // Parent and Teacher get 403 on Filament Admission routes
    $this->actingAs($parent)
        ->get('/admin/applications')
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get('/admin/applications')
        ->assertForbidden();

    // School Admin can access Filament Admission routes
    $this->actingAs($admin)
        ->get('/admin/applications')
        ->assertSuccessful();
});
