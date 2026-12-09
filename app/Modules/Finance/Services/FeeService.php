<?php

namespace App\Modules\Finance\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\StudentDiscount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FeeService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected ReceiptService $receiptService,
        protected PaystackService $paystackService,
    ) {}

    /**
     * Format integer kobo into Naira currency display string (e.g. 5000000 -> "₦50,000.00").
     */
    public static function formatKobo(int $kobo): string
    {
        return '₦'.number_format($kobo / 100, 2);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFeeStructure(array $data): FeeStructure
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return FeeStructure::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => (int) $data['class_id'],
            'term_id' => (int) $data['term_id'],
            'name' => $data['name'],
            'amount_kobo' => (int) $data['amount_kobo'],
            'is_mandatory' => (bool) ($data['is_mandatory'] ?? true),
            'due_date' => $data['due_date'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFeeStructure(FeeStructure $feeStructure, array $data): FeeStructure
    {
        if (isset($data['amount_kobo'])) {
            $data['amount_kobo'] = (int) $data['amount_kobo'];
        }

        $feeStructure->update($data);

        return $feeStructure->refresh();
    }

    public function assignDiscountToStudent(int $studentId, int $discountId, ?int $approvedBy = null): StudentDiscount
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $discount = Discount::query()->forSchool($student->school_id)->findOrFail($discountId);

        return StudentDiscount::query()->forSchool($student->school_id)->firstOrCreate(
            [
                'student_id' => $student->getKey(),
                'discount_id' => $discount->getKey(),
            ],
            [
                'school_id' => $student->school_id,
                'approved_by' => $approvedBy ?? Auth::id(),
            ],
        );
    }

    /**
     * Generate an invoice for a student and term from active class fee structures,
     * applying active student discounts in pure integer kobo arithmetic.
     * Returns existing non-cancelled invoice if one already exists (no duplicates).
     *
     * @throws ValidationException
     */
    public function generateInvoiceForStudent(int $studentId, int $termId, ?int $createdBy = null): Invoice
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        $existing = Invoice::query()
            ->forSchool($schoolId)
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing !== null) {
            return $existing->load(['items', 'payments']);
        }

        if ($student->class_id === null) {
            throw ValidationException::withMessages([
                'student_id' => ['Student is not assigned to a class.'],
            ]);
        }

        $feeStructures = FeeStructure::query()
            ->forSchool($schoolId)
            ->where('class_id', $student->class_id)
            ->where('term_id', $termId)
            ->where('is_active', true)
            ->get();

        if ($feeStructures->isEmpty()) {
            throw ValidationException::withMessages([
                'fee_structures' => ['No active fee structures configured for this student class and term.'],
            ]);
        }

        return DB::transaction(function () use ($student, $schoolId, $termId, $feeStructures, $createdBy): Invoice {
            $totalKobo = (int) $feeStructures->sum('amount_kobo');
            $tuitionKobo = (int) $feeStructures
                ->filter(fn (FeeStructure $fee): bool => str_contains(strtolower($fee->name), 'tuition'))
                ->sum('amount_kobo');

            $studentDiscounts = StudentDiscount::query()
                ->forSchool($schoolId)
                ->with('discount')
                ->where('student_id', $student->getKey())
                ->get();

            $discountKobo = 0;

            foreach ($studentDiscounts as $sd) {
                $discount = $sd->discount;
                if ($discount === null || ! $discount->is_active) {
                    continue;
                }

                $base = $discount->applies_to === 'tuition_only' ? $tuitionKobo : $totalKobo;

                if ($discount->type === 'percentage') {
                    $discountKobo += intdiv($base * (int) $discount->value, 100);
                } else {
                    $discountKobo += min($base, (int) $discount->value);
                }
            }

            // Also apply student-level FeeDiscounts / Waivers (Step 16 Part G)
            $feeDiscounts = \App\Modules\SaaS\Models\FeeDiscount::query()
                ->forSchool($schoolId)
                ->where('student_id', $student->getKey())
                ->get();

            foreach ($feeDiscounts as $fd) {
                if ($fd->percentage !== null && $fd->percentage > 0) {
                    $discountKobo += intdiv($totalKobo * (int) $fd->percentage, 100);
                } elseif ($fd->amount_kobo !== null && $fd->amount_kobo > 0) {
                    $discountKobo += min($totalKobo, (int) $fd->amount_kobo);
                }
            }

            // Never allow discount to exceed total (no negative balance)
            $discountKobo = min($totalKobo, $discountKobo);
            $balanceKobo = max(0, $totalKobo - $discountKobo);

            $dueDate = $feeStructures->whereNotNull('due_date')->min('due_date')
                ?? now()->addDays(30)->toDateString();

            $invoice = Invoice::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'student_id' => $student->getKey(),
                'term_id' => $termId,
                'invoice_no' => $this->generateUniqueInvoiceNo($schoolId),
                'total_kobo' => $totalKobo,
                'discount_kobo' => $discountKobo,
                'paid_kobo' => 0,
                'balance_kobo' => $balanceKobo,
                'status' => $balanceKobo === 0 ? 'paid' : 'unpaid',
                'due_date' => $dueDate,
                'created_by' => $createdBy ?? Auth::id(),
            ]);

            foreach ($feeStructures as $fee) {
                InvoiceItem::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'invoice_id' => $invoice->getKey(),
                    'fee_structure_id' => $fee->getKey(),
                    'name' => $fee->name,
                    'amount_kobo' => (int) $fee->amount_kobo,
                ]);
            }

            Log::info('Invoice generated', [
                'school_id' => $schoolId,
                'invoice_id' => $invoice->getKey(),
                'invoice_no' => $invoice->invoice_no,
                'student_id' => $student->getKey(),
                'total_kobo' => $totalKobo,
                'discount_kobo' => $discountKobo,
                'balance_kobo' => $balanceKobo,
            ]);

            return $invoice->fresh(['items', 'payments']);
        });
    }

    public function generateInvoicesForClass(int $classId, int $termId, ?int $createdBy = null): int
    {
        $students = Student::query()
            ->withoutSchoolScope()
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->get();

        $count = 0;

        foreach ($students as $student) {
            $this->generateInvoiceForStudent($student->getKey(), $termId, $createdBy);
            $count++;
        }

        return $count;
    }

    /**
     * Record a payment against an invoice in integer kobo.
     * Prevents overpayment (negative balance) unless $allowOverpay is explicitly true.
     *
     * @throws ValidationException
     */
    public function recordPayment(
        int $invoiceId,
        int $amountKobo,
        string $method,
        ?string $reference = null,
        ?string $proofPath = null,
        bool $allowOverpay = false,
    ): Payment {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages([
                'amount_kobo' => ['Payment amount must be greater than zero.'],
            ]);
        }

        /** @var Invoice $invoice */
        $invoice = Invoice::query()->withoutSchoolScope()->findOrFail($invoiceId);

        if ($invoice->status === 'cancelled') {
            throw ValidationException::withMessages([
                'invoice_id' => ['Cannot record payment on a cancelled invoice.'],
            ]);
        }

        if (! $allowOverpay && $amountKobo > (int) $invoice->balance_kobo) {
            throw ValidationException::withMessages([
                'amount_kobo' => ['Payment amount exceeds the remaining invoice balance of '.self::formatKobo((int) $invoice->balance_kobo).'.'],
            ]);
        }

        $ref = $reference ?: 'PAY-'.date('Y').'-'.strtoupper(Str::random(8));

        $payment = DB::transaction(function () use ($invoice, $amountKobo, $method, $ref, $proofPath): Payment {
            return Payment::query()->forSchool($invoice->school_id)->create([
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->getKey(),
                'student_id' => $invoice->student_id,
                'amount_kobo' => $amountKobo,
                'method' => $method,
                'reference' => $ref,
                'proof_path' => $proofPath,
                'status' => 'pending',
                'paid_at' => now(),
            ]);
        });

        Log::info('Payment recorded', [
            'school_id' => $invoice->school_id,
            'payment_id' => $payment->getKey(),
            'invoice_id' => $invoice->getKey(),
            'amount_kobo' => $amountKobo,
            'method' => $method,
            'reference' => $ref,
        ]);

        if ($method === 'paystack') {
            $verification = $this->paystackService->verifyPayment($ref);
            if ($verification['status'] === true) {
                return $this->verifyPayment($payment->getKey());
            }

            $payment->update([
                'status' => 'failed',
                'metadata' => $verification,
            ]);
        }

        return $payment->refresh();
    }

    /**
     * Verify a pending payment, update invoice totals/status atomically,
     * and generate the official Receipt PDF.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function verifyPayment(int $paymentId, ?User $verifier = null): Payment
    {
        /** @var Payment $payment */
        $payment = Payment::query()->withoutSchoolScope()->with('invoice')->findOrFail($paymentId);

        if ($verifier !== null) {
            $allowed = $this->tenantContext->runFor(
                (int) $payment->school_id,
                fn (): bool => Gate::forUser($verifier)->allows('verify', $payment),
            );

            if (! $allowed) {
                throw new AuthorizationException('Only an Admin or Bursar can verify payments.');
            }
        }

        if ($payment->status === 'verified') {
            return $payment;
        }

        DB::transaction(function () use ($payment, $verifier): void {
            /** @var Invoice $invoice */
            $invoice = Invoice::query()
                ->withoutSchoolScope()
                ->lockForUpdate()
                ->findOrFail($payment->invoice_id);

            $amountKobo = (int) $payment->amount_kobo;
            if ($amountKobo > (int) $invoice->balance_kobo) {
                throw ValidationException::withMessages([
                    'amount_kobo' => ['Cannot verify payment: amount exceeds remaining invoice balance.'],
                ]);
            }

            $newPaidKobo = (int) $invoice->paid_kobo + $amountKobo;
            $newBalanceKobo = max(0, (int) $invoice->total_kobo - (int) $invoice->discount_kobo - $newPaidKobo);
            $newStatus = $newBalanceKobo === 0 ? 'paid' : 'partial';

            $payment->update([
                'status' => 'verified',
                'verified_by' => $verifier?->getKey() ?? Auth::id(),
                'verified_at' => now(),
            ]);

            $invoice->update([
                'paid_kobo' => $newPaidKobo,
                'balance_kobo' => $newBalanceKobo,
                'status' => $newStatus,
            ]);

            Log::info('Payment verified & invoice updated', [
                'school_id' => $payment->school_id,
                'payment_id' => $payment->getKey(),
                'invoice_id' => $invoice->getKey(),
                'amount_kobo' => $amountKobo,
                'new_paid_kobo' => $newPaidKobo,
                'new_balance_kobo' => $newBalanceKobo,
                'new_status' => $newStatus,
                'verified_by' => $verifier?->getKey() ?? Auth::id(),
            ]);
        });

        $payment->refresh();
        $this->receiptService->generate($payment);

        return $payment->fresh(['invoice', 'receipt']);
    }

    /**
     * @throws AuthorizationException
     */
    public function rejectPayment(int $paymentId, string $reason, ?User $verifier = null): Payment
    {
        /** @var Payment $payment */
        $payment = Payment::query()->withoutSchoolScope()->findOrFail($paymentId);

        if ($verifier !== null) {
            $allowed = $this->tenantContext->runFor(
                (int) $payment->school_id,
                fn (): bool => Gate::forUser($verifier)->allows('reject', $payment),
            );

            if (! $allowed) {
                throw new AuthorizationException('Only an Admin or Bursar can reject payments.');
            }
        }

        $payment->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'verified_by' => $verifier?->getKey() ?? Auth::id(),
            'verified_at' => now(),
        ]);

        Log::info('Payment rejected', [
            'school_id' => $payment->school_id,
            'payment_id' => $payment->getKey(),
            'reason' => $reason,
        ]);

        return $payment->refresh();
    }

    public function markInvoiceOverdue(Invoice $invoice): Invoice
    {
        if (! in_array($invoice->status, ['paid', 'cancelled'], true)) {
            $invoice->update(['status' => 'overdue']);
        }

        return $invoice->refresh();
    }

    public function cancelInvoice(Invoice $invoice, string $reason = ''): Invoice
    {
        $invoice->update([
            'status' => 'cancelled',
            'notes' => trim(($invoice->notes ? $invoice->notes."\n" : '')."Cancelled: {$reason}"),
        ]);

        Log::info('Invoice cancelled', [
            'school_id' => $invoice->school_id,
            'invoice_id' => $invoice->getKey(),
            'reason' => $reason,
        ]);

        return $invoice->refresh();
    }

    /**
     * @return array{invoices: Collection<int, Invoice>, total_owed_kobo: int}
     */
    public function getDebtors(int $termId, ?int $classId = null): array
    {
        $invoices = Invoice::query()
            ->with(['student.schoolClass'])
            ->where('term_id', $termId)
            ->where('balance_kobo', '>', 0)
            ->where('status', '!=', 'cancelled')
            ->when($classId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('class_id', $classId)))
            ->orderByDesc('balance_kobo')
            ->get();

        return [
            'invoices' => $invoices,
            'total_owed_kobo' => (int) $invoices->sum('balance_kobo'),
        ];
    }

    public function getRevenue(int $termId): int
    {
        return (int) Payment::query()
            ->where('status', 'verified')
            ->whereHas('invoice', fn ($q) => $q->where('term_id', $termId))
            ->sum('amount_kobo');
    }

    /**
     * Create a transport fee invoice (pure integer kobo) for a student subscription.
     */
    public function createInvoiceForTransport(
        int $studentId,
        int $termId,
        string $description,
        int $feeKobo,
        ?int $createdBy = null,
    ): Invoice {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        if ($feeKobo <= 0) {
            throw ValidationException::withMessages([
                'fee_kobo' => ['Transport fee must be greater than zero.'],
            ]);
        }

        return DB::transaction(function () use ($student, $schoolId, $termId, $description, $feeKobo, $createdBy): Invoice {
            $creatorId = $createdBy
                ?? Auth::id()
                ?? User::query()->forSchool($schoolId)->value('id')
                ?? User::query()->withoutSchoolScope()->value('id');

            $invoice = Invoice::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'student_id' => $student->getKey(),
                'term_id' => $termId,
                'invoice_no' => $this->generateUniqueInvoiceNo($schoolId),
                'total_kobo' => $feeKobo,
                'discount_kobo' => 0,
                'paid_kobo' => 0,
                'balance_kobo' => $feeKobo,
                'status' => 'unpaid',
                'due_date' => now()->addDays(14)->toDateString(),
                'notes' => $description,
                'created_by' => $creatorId,
            ]);

            InvoiceItem::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'invoice_id' => $invoice->getKey(),
                'fee_structure_id' => null,
                'name' => $description,
                'amount_kobo' => $feeKobo,
            ]);

            return $invoice->load('items');
        });
    }

    protected function generateUniqueInvoiceNo(int $schoolId): string
    {
        $year = date('Y');

        do {
            $invoiceNo = 'INV-'.$year.'-'.strtoupper(Str::random(6));
        } while (
            Invoice::withTrashed()
                ->forSchool($schoolId)
                ->where('invoice_no', $invoiceNo)
                ->exists()
        );

        return $invoiceNo;
    }
}
