<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Communication\Jobs\BulkSmsJob;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Communication\Models\MessageTemplate;
use App\Modules\Communication\Models\SmsLog;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

it('sends SMS with Nigerian phone normalization, replaces template placeholders, chunks bulk SMS jobs, and integrates with Attendance absent notifications', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Beacon Comms Academy'],
        adminData: ['name' => 'Comms Admin', 'email' => 'comms-admin@beacon.test', 'password' => 'password123'],
    );
    $admin = User::query()->forSchool($school)->where('email', 'comms-admin@beacon.test')->first();
    $service = app(CommunicationService::class);

    // 1. sendSms normalizes 080... to +234... and logs to sms_logs
    $log = $service->sendSms('08031234567', 'Hello parent!', $school->id, $admin->id, $admin->id);
    expect($log->recipient_phone)->toBe('+2348031234567')
        ->and($log->status)->toBe('sent')
        ->and($log->provider)->toBe('termii')
        ->and($log->provider_message_id)->toStartWith('TRM-MOCK-');

    // 2. Template placeholder replacement
    MessageTemplate::query()->forSchool($school)->create([
        'school_id' => $school->id,
        'key' => 'fee_reminder',
        'channel' => 'sms',
        'body' => 'Dear Parent, fee balance for {student_name} is {balance}. Due date {date}. {school_name}',
        'is_active' => true,
    ]);

    $rendered = $service->renderTemplate($school->id, 'fee_reminder', [
        'student_name' => 'Ada Okafor',
        'balance' => '₦50,000.00',
        'date' => '2026-10-01',
        'school_name' => 'Beacon Comms Academy',
    ]);
    expect($rendered)->toBe('Dear Parent, fee balance for Ada Okafor is ₦50,000.00. Due date 2026-10-01. Beacon Comms Academy');

    // 3. Bulk SMS chunks 50 at a time (55 users -> 2 queued BulkSmsJob dispatches)
    Queue::fake();
    $users = User::factory()->count(55)->forSchool($school)->create([
        'phone' => '08091234567',
    ]);
    $count = $service->sendBulkSms($users->pluck('id')->all(), 'Important notice', $school->id, $admin);
    expect($count)->toBe(55);
    Queue::assertPushed(BulkSmsJob::class, 2);
});

it('integrates Attendance absent notification through CommunicationService and exposes Notification Bell API', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Integration School']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $parent = User::factory()->forSchool($school)->create(['phone' => '08039876543']);
    $student = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'parent_id' => $parent->id,
    ]);

    // Marking student absent triggers NotifyParentJob -> CommunicationInterface -> CommunicationService
    app(AttendanceService::class)->markSingle($student->id, now()->toDateString(), 'absent');

    expect(SmsLog::query()->forSchool($school)->where('recipient_user_id', $parent->id)->count())->toBe(1)
        ->and(AppNotification::query()->forSchool($school)->where('user_id', $parent->id)->count())->toBe(1);

    // Notification Bell API
    Sanctum::actingAs($parent);

    $bell = $this->getJson('/api/v1/notifications')
        ->assertSuccessful()
        ->assertJsonPath('unread_count', 1);

    $notifId = $bell->json('notifications.0.id');

    $this->postJson("/api/v1/notifications/{$notifId}/read")
        ->assertSuccessful()
        ->assertJsonPath('data.is_read', true);

    $this->getJson('/api/v1/notifications')
        ->assertSuccessful()
        ->assertJsonPath('unread_count', 0);
});
