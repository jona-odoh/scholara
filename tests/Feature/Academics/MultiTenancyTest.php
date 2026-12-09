<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;

it('isolates SchoolClass records strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'North Campus'],
        adminData: [
            'name' => 'Admin North',
            'email' => 'admin@north.test',
            'password' => 'password123',
        ],
    );

    $schoolB = $schoolService->create(
        data: ['name' => 'South Campus'],
        adminData: [
            'name' => 'Admin South',
            'email' => 'admin@south.test',
            'password' => 'password123',
        ],
    );

    $classA = SchoolClass::factory()->forSchool($schoolA)->create(['name' => 'NorthOnlyJSS1', 'arm' => 'A']);
    $classB = SchoolClass::factory()->forSchool($schoolB)->create(['name' => 'SouthOnlyJSS1', 'arm' => 'A']);

    $adminB = User::query()->forSchool($schoolB)->where('email', 'admin@south.test')->first();

    app(TenantContext::class)->runFor($schoolB->id, function () use ($classA, $classB): void {
        expect(SchoolClass::query()->pluck('id')->all())->toBe([$classB->id])
            ->and(SchoolClass::query()->find($classA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/classes')
        ->assertSuccessful()
        ->assertSee('SouthOnlyJSS1')
        ->assertDontSee('NorthOnlyJSS1');

    $this->actingAs($adminB)->get('/admin/terms')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/subjects')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/timetables')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/lesson-plans')->assertSuccessful();
});
