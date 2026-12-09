<?php

use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

it('rejects leave when end_date is before start_date or overlaps an existing leave', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Oakwood College']);
    $teacher = User::factory()->forSchool($school)->create();
    $service = app(AttendanceService::class);

    // Reject end < start
    expect(fn () => $service->requestLeave(
        userId: $teacher->id,
        type: 'sick',
        startDate: '2026-10-10',
        endDate: '2026-10-08',
        reason: 'Invalid range',
    ))->toThrow(ValidationException::class);

    // Valid leave
    $leave = $service->requestLeave(
        userId: $teacher->id,
        type: 'annual',
        startDate: '2026-10-10',
        endDate: '2026-10-15',
        reason: 'Annual break',
    );

    expect($leave->status)->toBe('pending');

    // Overlapping leave rejected
    expect(fn () => $service->requestLeave(
        userId: $teacher->id,
        type: 'casual',
        startDate: '2026-10-12',
        endDate: '2026-10-18',
        reason: 'Overlapping request',
    ))->toThrow(ValidationException::class);
});

it('allows only admin or HOD to approve leave requests', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Pinecrest School'],
        adminData: ['name' => 'School Admin', 'email' => 'admin@pinecrest.test', 'password' => 'password123'],
    );

    $teacher = User::factory()->forSchool($school)->create();
    $otherTeacher = User::factory()->forSchool($school)->create();
    $admin = User::query()->forSchool($school)->where('email', 'admin@pinecrest.test')->first();

    app(TenantContext::class)->runFor($school->id, function () use ($teacher, $otherTeacher): void {
        $teacher->assignRole('teacher');
        $otherTeacher->assignRole('teacher');
    });

    $service = app(AttendanceService::class);
    $leave = $service->requestLeave(
        userId: $teacher->id,
        type: 'casual',
        startDate: '2026-11-01',
        endDate: '2026-11-03',
        reason: 'Family event',
    );

    // Another teacher cannot approve
    expect(fn () => $service->approveLeave($leave, $otherTeacher))
        ->toThrow(AuthorizationException::class);

    // Admin can approve
    $approved = $service->approveLeave($leave, $admin);
    expect($approved->status)->toBe('approved')
        ->and($approved->approved_by)->toBe($admin->id)
        ->and($approved->approved_at)->not->toBeNull();
});
