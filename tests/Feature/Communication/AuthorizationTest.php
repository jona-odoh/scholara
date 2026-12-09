<?php

use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;

it('prevents parents from publishing announcements and teachers from sending bulk SMS to all, while allowing admins', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Auth Comms School'],
        adminData: ['name' => 'School Admin', 'email' => 'comms-auth@school.test', 'password' => 'password123'],
    );

    $admin = User::query()->forSchool($school)->where('email', 'comms-auth@school.test')->first();
    $parent = User::factory()->forSchool($school)->create(['phone' => '08031112222']);
    $teacher = User::factory()->forSchool($school)->create(['phone' => '08033334444']);

    app(TenantContext::class)->runFor($school->id, function () use ($parent, $teacher): void {
        $parent->assignRole('parent');
        $teacher->assignRole('teacher');
    });

    $announcement = Announcement::query()->forSchool($school)->create([
        'school_id' => $school->id,
        'author_id' => $admin->id,
        'title' => 'Holiday Notice',
        'body' => 'School closes Friday.',
        'audience' => 'all',
    ]);

    $service = app(CommunicationService::class);

    // Parent cannot publish announcement
    expect(fn () => $service->sendAnnouncement($announcement, $parent))
        ->toThrow(AuthorizationException::class);

    // Teacher cannot send bulk SMS to 'all'
    expect(fn () => $service->sendBulkSms('all', 'Broadcast', $school->id, $teacher))
        ->toThrow(AuthorizationException::class);

    // Admin CAN publish announcement and send bulk SMS to 'all'
    $notified = $service->sendAnnouncement($announcement, $admin);
    expect($notified)->toBeGreaterThanOrEqual(2);

    $sentCount = $service->sendBulkSms('all', 'Admin Broadcast', $school->id, $admin);
    expect($sentCount)->toBeGreaterThanOrEqual(2);
});
