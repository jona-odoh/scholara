<?php

use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Spatie\Permission\Models\Role;

it('creates a school with auto-generated slug, code, and tenant-scoped default roles', function (): void {
    $service = app(SchoolService::class);

    $school = $service->create([
        'name' => 'Greenfield High School',
        'email' => 'info@greenfield.edu',
        'currency' => 'usd',
    ]);

    expect($school)->toBeInstanceOf(School::class)
        ->and($school->slug)->toBe('greenfield-high-school')
        ->and($school->code)->toStartWith('GRE')
        ->and($school->currency)->toBe('USD')
        ->and($school->is_active)->toBeTrue();

    $roles = Role::query()->where('school_id', $school->id)->pluck('name')->all();

    expect($roles)->toContain('school_admin', 'teacher', 'student', 'parent');
});

it('bootstraps a school with an initial academic year and school administrator', function (): void {
    $service = app(SchoolService::class);

    $school = $service->create(
        data: ['name' => 'Oakridge International'],
        adminData: [
            'name' => 'Principal Jane',
            'email' => 'principal@oakridge.edu',
            'password' => 'SecretPass123!',
        ],
        academicYearData: [
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ],
    );

    $admin = User::query()->forSchool($school)->where('email', 'principal@oakridge.edu')->first();
    $year = AcademicYear::query()->forSchool($school)->where('name', '2026-2027')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->school_id)->toBe($school->id)
        ->and($year)->not->toBeNull()
        ->and($year->is_current)->toBeTrue();

    app(TenantContext::class)->runFor($school->id, function () use ($admin): void {
        expect($admin->hasRole('school_admin'))->toBeTrue();
    });
});

it('updates and toggles active status of a school via SchoolService', function (): void {
    $service = app(SchoolService::class);
    $school = School::factory()->create(['name' => 'Old Name', 'is_active' => true]);

    $updated = $service->update($school, ['name' => 'New Name', 'currency' => 'eur']);
    expect($updated->name)->toBe('New Name')
        ->and($updated->currency)->toBe('EUR');

    $deactivated = $service->setActiveStatus($updated, false);
    expect($deactivated->is_active)->toBeFalse();
});
