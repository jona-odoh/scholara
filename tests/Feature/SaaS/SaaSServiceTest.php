<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Services\SaaSService;
use Illuminate\Validation\ValidationException;

it('handles trial subscription, grace expiry cron, +120d termly renewal, and student quota enforcement', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();

    $saas = app(SaaSService::class);

    $trialPlan = $saas->createPlan([
        'name' => 'Trial',
        'slug' => 'trial-'.uniqid(),
        'price_kobo' => 0,
        'billing_cycle' => 'monthly',
        'duration_days' => 14,
        'max_students' => 1,
        'max_staff' => 5,
        'max_storage_mb' => 100,
    ]);

    $termlyPlan = $saas->createPlan([
        'name' => 'Termly',
        'slug' => 'termly-'.uniqid(),
        'price_kobo' => 4000000,
        'billing_cycle' => 'termly',
        'duration_days' => 120,
        'max_students' => 500,
        'max_staff' => 50,
        'max_storage_mb' => 2048,
    ]);

    // 1. Subscribe creates trialing
    $sub = $saas->subscribeSchool($school->id, $trialPlan->id);
    expect($sub->status)->toBe('trialing');

    // 2. Quota enforcement blocks 2nd student when max_students = 1
    Student::factory()->forSchool($school)->create(['created_by' => $admin->id, 'status' => 'active']);
    expect(fn () => Student::factory()->forSchool($school)->create(['created_by' => $admin->id, 'status' => 'active']))
        ->toThrow(ValidationException::class);

    // 3. checkSubscriptions moves past_due -> expired after 7-day grace
    $sub->update([
        'status' => 'past_due',
        'ends_at' => now()->subDays(10),
        'grace_ends_at' => now()->subDays(3),
    ]);

    $summary = $saas->checkSubscriptions();
    expect($summary['expired'])->toBe(1)
        ->and($sub->refresh()->status)->toBe('expired');

    // 4. Termly renewal extends by +120 days on verifyBankPayment
    $termlySub = $saas->subscribeSchool($school->id, $termlyPlan->id);
    $originalEnds = $termlySub->ends_at->copy();
    $invoice = SaaSInvoice::query()->withoutSchoolScope()->where('saas_subscription_id', $termlySub->id)->firstOrFail();

    $saas->verifyBankPayment($invoice->id, null, $admin);
    $termlySub->refresh();

    expect($invoice->refresh()->status)->toBe('paid')
        ->and((int) round($originalEnds->diffInDays($termlySub->ends_at)))->toBe(120);
});
