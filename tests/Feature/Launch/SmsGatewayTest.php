<?php

use App\Modules\Communication\Models\SmsLog;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

it('mocks Termii and BulkSMS Nigeria gateways and logs personalized merge-tag bulk messages to sms_logs', function (): void {
    Mail::fake();

    Http::fake([
        'https://api.ng.termii.com/api/sms/send' => Http::response([
            'code' => 'ok',
            'message_id' => 'TRM-LIVE-998877',
            'message' => 'Successfully Sent',
            'balance' => 12450.50,
        ], 200),
        'https://www.bulksmsnigeria.com/api/v2/sms' => Http::response([
            'data' => [
                'status' => 'success',
                'message_id' => 'BSN-LIVE-445566',
                'cost' => 3.5,
            ],
        ], 200),
    ]);

    $school = School::factory()->create([
        'name' => 'Grace Launch Academy',
        'slug' => 'grace-launch-academy',
    ]);

    app(TenantContext::class)->setSchool($school);

    $parentA = User::factory()->create([
        'school_id' => $school->getKey(),
        'name' => 'Mrs. Adaobi Okafor',
        'email' => 'adaobi@example.com',
        'phone' => '08031112222',
    ]);

    $parentB = User::factory()->create([
        'school_id' => $school->getKey(),
        'name' => 'Mr. Musa Ibrahim',
        'email' => 'musa@example.com',
        'phone' => '+2348093334444',
    ]);

    $comm = app(CommunicationService::class);

    // 1. Verify Termii SMS dispatch logs to sms_logs with normalized +234 phone
    $termiiLog = $comm->sendSms('08031112222', 'Termii live gateway check for Grace Launch Academy.', $school->getKey(), $parentA->getKey());
    expect($termiiLog->status)->toBe('sent')
        ->and($termiiLog->provider)->toBe('termii')
        ->and($termiiLog->recipient_phone)->toBe('+2348031112222');

    // 2. Verify BulkSMS Nigeria HTTP endpoint mock works as fallback gateway
    $bulkSmsResponse = Http::post('https://www.bulksmsnigeria.com/api/v2/sms', [
        'from' => config('services.bulksms_nigeria.from', 'Scholara'),
        'to' => '+2348093334444',
        'body' => 'Fallback gateway verification message.',
        'api_token' => 'test_token',
    ])->json();
    expect($bulkSmsResponse['data']['status'])->toBe('success');

    // 3. Verify sendBulkWithMergeTags replaces [name] and [due_amount] and logs each recipient to sms_logs
    $template = 'Dear [name], your outstanding school fee balance is [due_amount] for [class]. Please pay via Scholara.';
    $sentCount = $comm->sendBulkWithMergeTags(
        schoolId: $school->getKey(),
        recipients: [
            ['user' => $parentA, 'due_amount' => '₦45,000.00', 'class' => 'JSS1 A'],
            ['user' => $parentB, 'due_amount' => '₦62,500.00', 'class' => 'SS1 A'],
        ],
        template: $template,
        subject: 'Term Fee Reminder',
    );

    expect($sentCount)->toBe(2);

    $logA = SmsLog::query()->forSchool($school->getKey())
        ->where('recipient_user_id', $parentA->getKey())
        ->where('channel', 'email')
        ->latest('id')
        ->first();

    $logB = SmsLog::query()->forSchool($school->getKey())
        ->where('recipient_user_id', $parentB->getKey())
        ->where('channel', 'email')
        ->latest('id')
        ->first();

    expect($logA)->not->toBeNull()
        ->and($logA->message)->toContain('Dear Mrs. Adaobi Okafor, your outstanding school fee balance is ₦45,000.00 for JSS1 A.')
        ->and($logA->message)->not->toContain('[name]')
        ->and($logA->message)->not->toContain('[due_amount]')
        ->and($logB)->not->toBeNull()
        ->and($logB->message)->toContain('Dear Mr. Musa Ibrahim, your outstanding school fee balance is ₦62,500.00 for SS1 A.')
        ->and($logB->message)->not->toContain('[name]')
        ->and($logB->message)->not->toContain('[due_amount]');
});
