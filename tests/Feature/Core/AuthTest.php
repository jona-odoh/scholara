<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuthService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Hash;

it('authenticates an active user and sets their school tenant context', function (): void {
    $school = School::factory()->create(['is_active' => true]);
    $user = User::factory()->forSchool($school)->create([
        'email' => 'teacher@scholara.test',
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->post(route('login.attempt'), [
        'email' => 'teacher@scholara.test',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('core.dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(app(TenantContext::class)->getSchoolId())->toBe($school->id);
});

it('rejects login when a user belongs to an inactive school', function (): void {
    $school = School::factory()->inactive()->create();
    User::factory()->forSchool($school)->create([
        'email' => 'blocked@scholara.test',
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->post(route('login.attempt'), [
        'email' => 'blocked@scholara.test',
        'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('registers a school-scoped user via AuthService and assigns a tenant role', function (): void {
    $school = School::factory()->create();
    $authService = app(AuthService::class);

    $user = $authService->register($school, [
        'name' => 'New Teacher',
        'email' => 'newteacher@scholara.test',
        'password' => 'SecretPass123!',
    ], role: 'teacher');

    expect($user->school_id)->toBe($school->id);

    app(TenantContext::class)->runFor($school->id, function () use ($user): void {
        expect($user->hasRole('teacher'))->toBeTrue();
    });
});
