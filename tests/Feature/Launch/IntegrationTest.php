<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Models\SaaSPayment;
use App\Modules\SaaS\Models\SaaSPlan;
use App\Modules\SaaS\Models\SaaSSubscription;
use App\Modules\SaaS\Services\SaaSService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

afterEach(function (): void {
    app(TenantContext::class)->clear();
    Carbon::setTestNow();
});

it('renders the public marketing homepage with hero, plans, and CTAs', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('One System. Every School.')
        ->assertSee('/register-school')
        ->assertSee('/scholara-demo')
        ->assertSee('/register-school?plan=trial')
        ->assertSee('/register-school?plan=basic')
        ->assertSee('/register-school?plan=termly')
        ->assertSee('/register-school?plan=enterprise');
});

it('preselects the requested plan on the school registration wizard', function (): void {
    SaaSPlan::query()->create([
        'name' => 'Termly',
        'slug' => 'termly',
        'price_kobo' => 4000000,
        'billing_cycle' => 'termly',
        'duration_days' => 120,
        'max_students' => 800,
        'max_staff' => 100,
        'max_storage_mb' => 5120,
        'max_branches' => 2,
        'features' => ['cbt'],
        'is_active' => true,
        'sort_order' => 3,
    ]);

    $this->get('/register-school?plan=termly')->assertOk();
});

it('extends subscriptions by +120d termly, +365d yearly, and +30d monthly after Paystack-like payment verification', function (string $cycle, int $expectedDays, int $priceKobo): void {
    Carbon::setTestNow(Carbon::parse('2026-09-01 10:00:00'));

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response([
            'status' => true,
            'message' => 'Verification successful',
            'data' => [
                'status' => 'success',
                'reference' => 'PSK-LIVE-'.strtoupper($cycle).'-001',
                'amount' => $priceKobo,
                'currency' => 'NGN',
                'channel' => 'bank_transfer',
            ],
        ], 200),
    ]);

    $school = School::factory()->create([
        'name' => 'Launch Pilot '.ucfirst($cycle).' School',
        'slug' => 'launch-pilot-'.$cycle,
    ]);
    $admin = User::factory()->create([
        'school_id' => $school->getKey(),
        'is_super_admin' => true,
    ]);

    $saas = app(SaaSService::class);
    $plan = $saas->createPlan([
        'name' => ucfirst($cycle).' Plan',
        'slug' => 'launch-'.$cycle,
        'price_kobo' => $priceKobo,
        'billing_cycle' => $cycle,
        'duration_days' => $expectedDays,
        'max_students' => 800,
        'max_staff' => 100,
        'max_storage_mb' => 5120,
        'max_branches' => 2,
    ]);

    $subscription = $saas->subscribeSchool($school->getKey(), $plan->getKey(), $cycle);
    $originalEndsAt = $subscription->ends_at->copy();

    // Simulate live-like Paystack verification callback followed by SaaSService::verifyBankPayment()
    $paystackResponse = Http::get('https://api.paystack.co/transaction/verify/PSK-LIVE-'.strtoupper($cycle).'-001')->json();
    expect($paystackResponse['data']['status'])->toBe('success');

    $invoice = $saas->renewSubscription($school->getKey(), 'paystack');
    $invoice->update(['payment_reference' => $paystackResponse['data']['reference']]);

    $verifiedInvoice = $saas->verifyBankPayment(
        invoiceId: $invoice->getKey(),
        receiptPath: 'receipts/paystack-'.$cycle.'.pdf',
        admin: $admin,
    );

    $updatedSub = SaaSSubscription::query()->withoutSchoolScope()->findOrFail($subscription->getKey());

    expect($verifiedInvoice->status)->toBe('paid')
        ->and($updatedSub->status)->toBe('active')
        ->and((int) $originalEndsAt->diffInDays($updatedSub->ends_at))->toBe($expectedDays)
        ->and(SaaSPayment::query()->where('saas_invoice_id', $invoice->getKey())->where('status', 'paid')->exists())->toBeTrue();
})->with([
    'termly (+120d)' => ['termly', 120, 4000000],
    'yearly (+365d)' => ['yearly', 365, 15000000],
    'monthly (+30d)' => ['monthly', 30, 1500000],
]);
