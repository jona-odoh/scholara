<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Finance\Services\PaystackService;
use App\Modules\Finance\Services\ReceiptService;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

it('mocks Paystack initialize and verify in testing and validates HMAC SHA-512 webhook signatures', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Paystack Test Academy']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);

    $feeService = app(FeeService::class);
    $paystack = app(PaystackService::class);

    $feeService->createFeeStructure([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
    ]);

    $invoice = $feeService->generateInvoiceForStudent($student->id, $term->id);

    // Initialize payment (mocked in testing)
    $init = $paystack->initializePayment($invoice, 5000000, 'parent@test.com', 'https://scholara.test/callback');
    expect($init['authorization_url'])->toStartWith('https://checkout.paystack.com/mock/')
        ->and($init['reference'])->toStartWith('PSK-');

    // Verify payment (mocked in testing)
    $verified = $paystack->verifyPayment($init['reference']);
    expect($verified['status'])->toBeTrue()
        ->and($verified['transaction_status'])->toBe('success');

    // Create a pending payment and test webhook signature validation
    $payment = $feeService->recordPayment($invoice->id, 5000000, 'bank_transfer', $init['reference']);
    $rawPayload = json_encode([
        'event' => 'charge.success',
        'data' => [
            'reference' => $payment->reference,
        ],
    ], JSON_THROW_ON_ERROR);

    // Invalid signature rejected
    expect(fn () => $paystack->handleWebhook($rawPayload, 'invalid-signature'))
        ->toThrow(ValidationException::class);

    // Valid HMAC SHA-512 signature succeeds and verifies payment
    $validSig = hash_hmac('sha512', $rawPayload, (string) config('services.paystack.secret'));
    $handled = $paystack->handleWebhook($rawPayload, $validSig);

    expect($handled)->toBeTrue()
        ->and($payment->fresh()->status)->toBe('verified')
        ->and($invoice->fresh()->status)->toBe('paid');

    if ($payment->fresh()->receipt) {
        File::delete(app(ReceiptService::class)->getFullPath($payment->fresh()->receipt));
    }
});
