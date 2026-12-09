<?php

use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;

it('isolates students and applications strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'Alpha School'],
        adminData: [
            'name' => 'Admin Alpha',
            'email' => 'admin@alpha.test',
            'password' => 'password123',
        ],
    );

    $schoolB = $schoolService->create(
        data: ['name' => 'Beta School'],
        adminData: [
            'name' => 'Admin Beta',
            'email' => 'admin@beta.test',
            'password' => 'password123',
        ],
    );

    $studentA = Student::factory()->forSchool($schoolA)->create([
        'first_name' => 'AlphaUniqueStudent',
    ]);
    $studentB = Student::factory()->forSchool($schoolB)->create([
        'first_name' => 'BetaUniqueStudent',
    ]);

    $appA = Application::factory()->forSchool($schoolA)->create([
        'first_name' => 'AlphaUniqueApplicant',
    ]);
    $appB = Application::factory()->forSchool($schoolB)->create([
        'first_name' => 'BetaUniqueApplicant',
    ]);

    $adminB = User::query()->forSchool($schoolB)->where('email', 'admin@beta.test')->first();

    // Eloquent multi-tenancy isolation
    app(TenantContext::class)->runFor($schoolB->id, function () use ($studentA, $studentB, $appA, $appB): void {
        expect(Student::query()->pluck('id')->all())->toBe([$studentB->id])
            ->and(Student::query()->find($studentA->id))->toBeNull()
            ->and(Application::query()->pluck('id')->all())->toBe([$appB->id])
            ->and(Application::query()->find($appA->id))->toBeNull();
    });

    // Filament v4 resource isolation when logged in as School B admin
    $this->actingAs($adminB)
        ->get('/admin/students')
        ->assertSuccessful()
        ->assertSee('BetaUniqueStudent')
        ->assertDontSee('AlphaUniqueStudent');

    $this->actingAs($adminB)
        ->get('/admin/applications')
        ->assertSuccessful()
        ->assertSee('BetaUniqueApplicant')
        ->assertDontSee('AlphaUniqueApplicant');

    $this->actingAs($adminB)
        ->get('/admin/parents')
        ->assertSuccessful();
});
