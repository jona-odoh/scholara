<?php

use App\Modules\Communication\Models\Message;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;

it('isolates messages strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'Comms School A'],
        adminData: ['name' => 'Admin A', 'email' => 'comms-a@school.test', 'password' => 'password123'],
    );
    $schoolB = $schoolService->create(
        data: ['name' => 'Comms School B'],
        adminData: ['name' => 'Admin B', 'email' => 'comms-b@school.test', 'password' => 'password123'],
    );

    $adminA = User::query()->forSchool($schoolA)->where('email', 'comms-a@school.test')->first();
    $adminB = User::query()->forSchool($schoolB)->where('email', 'comms-b@school.test')->first();
    $userA = User::factory()->forSchool($schoolA)->create();
    $userB = User::factory()->forSchool($schoolB)->create();

    $msgA = Message::query()->forSchool($schoolA)->create([
        'school_id' => $schoolA->id,
        'sender_id' => $adminA->id,
        'receiver_id' => $userA->id,
        'subject' => 'SchoolAOnlySubject',
        'body' => 'Private to School A',
    ]);

    $msgB = Message::query()->forSchool($schoolB)->create([
        'school_id' => $schoolB->id,
        'sender_id' => $adminB->id,
        'receiver_id' => $userB->id,
        'subject' => 'SchoolBOnlySubject',
        'body' => 'Private to School B',
    ]);

    app(TenantContext::class)->runFor($schoolB->id, function () use ($msgA, $msgB): void {
        expect(Message::query()->pluck('id')->all())->toBe([$msgB->id])
            ->and(Message::query()->find($msgA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/messages')
        ->assertSuccessful()
        ->assertSee('SchoolBOnlySubject')
        ->assertDontSee('SchoolAOnlySubject');

    $this->actingAs($adminB)->get('/admin/announcements')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/sms-logs')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/message-templates')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/meetings')->assertSuccessful();
});
