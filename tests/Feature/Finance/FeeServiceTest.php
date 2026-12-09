<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Finance\Services\ReceiptService;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

it('generates an invoice with accurate integer kobo totals, applies 10% discount, prevents duplicates, blocks overpay, and generates receipt PDF on verification', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Sterling Finance Academy'],
        adminData: ['name' => 'Bursar Admin', 'email' => 'bursar@sterling.test', 'password' => 'password123'],
    );

    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $admin = User::query()->forSchool($school)->where('email', 'bursar@sterling.test')->first();

    $feeService = app(FeeService::class);

    // ₦50,000 + ₦5,000 + ₦10,000 = ₦65,000 (6,500,000 kobo)
    $feeService->createFeeStructure(['school_id' => $school->id, 'class_id' => $class->id, 'term_id' => $term->id, 'name' => 'Tuition', 'amount_kobo' => 5000000]);
    $feeService->createFeeStructure(['school_id' => $school->id, 'class_id' => $class->id, 'term_id' => $term->id, 'name' => 'PTA Levy', 'amount_kobo' => 500000]);
    $feeService->createFeeStructure(['school_id' => $school->id, 'class_id' => $class->id, 'term_id' => $term->id, 'name' => 'Uniform', 'amount_kobo' => 1000000]);

    // 10% discount on all => 10% of 6,500,000 = 650,000 kobo (₦6,500)
    $discount = Discount::query()->forSchool($school)->create([
        'school_id' => $school->id,
        'name' => 'Sibling 10%',
        'type' => 'percentage',
        'value' => 10,
        'applies_to' => 'all',
        'is_active' => true,
    ]);

    $feeService->assignDiscountToStudent($student->id, $discount->id, $admin->id);

    $invoice = $feeService->generateInvoiceForStudent($student->id, $term->id, $admin->id);

    expect($invoice->total_kobo)->toBe(6500000)
        ->and($invoice->discount_kobo)->toBe(650000)
        ->and($invoice->paid_kobo)->toBe(0)
        ->and($invoice->balance_kobo)->toBe(5850000)
        ->and($invoice->status)->toBe('unpaid');

    // Duplicate invoice NOT created
    $duplicate = $feeService->generateInvoiceForStudent($student->id, $term->id, $admin->id);
    expect($duplicate->id)->toBe($invoice->id)
        ->and(Invoice::query()->forSchool($school)->count())->toBe(1);

    // Overpayment rejected
    expect(fn () => $feeService->recordPayment($invoice->id, 5850001, 'cash'))
        ->toThrow(ValidationException::class);

    // Partial payment + verification
    $payment1 = $feeService->recordPayment($invoice->id, 2850000, 'cash', 'CASH-REF-001');
    expect($payment1->status)->toBe('pending');

    $verified1 = $feeService->verifyPayment($payment1->id, $admin);
    expect($verified1->status)->toBe('verified')
        ->and($invoice->fresh()->paid_kobo)->toBe(2850000)
        ->and($invoice->fresh()->balance_kobo)->toBe(3000000)
        ->and($invoice->fresh()->status)->toBe('partial');

    // Remaining payment + verification -> invoice becomes paid + receipt PDF exists
    $payment2 = $feeService->recordPayment($invoice->id, 3000000, 'bank_transfer', 'BANK-REF-002');
    $verified2 = $feeService->verifyPayment($payment2->id, $admin);

    expect($invoice->fresh()->paid_kobo)->toBe(5850000)
        ->and($invoice->fresh()->balance_kobo)->toBe(0)
        ->and($invoice->fresh()->status)->toBe('paid')
        ->and($verified2->receipt)->not->toBeNull();

    $receiptPath = app(ReceiptService::class)->getFullPath($verified2->receipt);
    expect(File::exists($receiptPath))->toBeTrue();

    // Clean up generated test PDFs
    File::delete(app(ReceiptService::class)->getFullPath($verified1->receipt));
    File::delete($receiptPath);
});
