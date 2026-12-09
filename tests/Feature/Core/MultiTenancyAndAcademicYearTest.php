<?php

use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AcademicYearService;
use App\Modules\Core\Support\TenantContext;

it('isolates tenant queries by school_id when TenantContext is active', function (): void {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    AcademicYear::factory()->forSchool($schoolA)->create(['name' => '2026-2027']);
    AcademicYear::factory()->forSchool($schoolB)->create(['name' => '2026-2027']);

    User::factory()->forSchool($schoolA)->create(['email' => 'a@school.test']);
    User::factory()->forSchool($schoolB)->create(['email' => 'b@school.test']);

    $context = app(TenantContext::class);

    $context->runFor($schoolA->id, function () use ($schoolA): void {
        expect(AcademicYear::query()->count())->toBe(1)
            ->and(AcademicYear::query()->first()->school_id)->toBe($schoolA->id)
            ->and(User::query()->count())->toBe(1)
            ->and(User::query()->first()->email)->toBe('a@school.test');
    });

    $context->runFor($schoolB->id, function () use ($schoolB): void {
        expect(AcademicYear::query()->count())->toBe(1)
            ->and(AcademicYear::query()->first()->school_id)->toBe($schoolB->id)
            ->and(User::query()->count())->toBe(1)
            ->and(User::query()->first()->email)->toBe('b@school.test');
    });
});

it('switches the current academic year atomically per school without affecting other schools', function (): void {
    $service = app(AcademicYearService::class);
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $yearA1 = $service->create($schoolA, [
        'name' => '2025-2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-06-30',
        'is_current' => true,
    ]);

    $yearB1 = $service->create($schoolB, [
        'name' => '2025-2026',
        'start_date' => '2025-09-01',
        'end_date' => '2026-06-30',
        'is_current' => true,
    ]);

    $yearA2 = $service->create($schoolA, [
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => true,
    ]);

    expect($yearA1->fresh()->is_current)->toBeFalse()
        ->and($yearA2->fresh()->is_current)->toBeTrue()
        ->and($yearB1->fresh()->is_current)->toBeTrue();
});
