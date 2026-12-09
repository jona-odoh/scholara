<?php

namespace App\Modules\Finance\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        $feeService = app(FeeService::class);

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school, $feeService): void {
            $term = Term::query()->forSchool($school)->where('is_current', true)->first();
            $jss1A = SchoolClass::query()
                ->forSchool($school)
                ->where('name', 'JSS1')
                ->where('arm', 'A')
                ->first();
            $admin = User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();

            if ($term === null || $jss1A === null) {
                return;
            }

            // 1. Fee structures for JSS1 A First Term (integer kobo)
            $feeItems = [
                ['name' => 'Tuition', 'amount_kobo' => 5000000, 'is_mandatory' => true],
                ['name' => 'PTA Levy', 'amount_kobo' => 500000, 'is_mandatory' => true],
                ['name' => 'Uniform', 'amount_kobo' => 1000000, 'is_mandatory' => true],
            ];

            foreach ($feeItems as $item) {
                FeeStructure::query()->forSchool($school)->firstOrCreate(
                    [
                        'school_id' => $school->getKey(),
                        'class_id' => $jss1A->getKey(),
                        'term_id' => $term->getKey(),
                        'name' => $item['name'],
                    ],
                    [
                        'amount_kobo' => $item['amount_kobo'],
                        'is_mandatory' => $item['is_mandatory'],
                        'due_date' => now()->addDays(21)->toDateString(),
                        'is_active' => true,
                    ],
                );
            }

            // 2. Discounts: Sibling 10%, Staff Child 50%
            $siblingDiscount = Discount::query()->forSchool($school)->firstOrCreate(
                ['school_id' => $school->getKey(), 'name' => 'Sibling 10%'],
                ['type' => 'percentage', 'value' => 10, 'applies_to' => 'all', 'is_active' => true],
            );

            Discount::query()->forSchool($school)->firstOrCreate(
                ['school_id' => $school->getKey(), 'name' => 'Staff Child 50%'],
                ['type' => 'percentage', 'value' => 50, 'applies_to' => 'tuition_only', 'is_active' => true],
            );

            // Ensure at least 10 students are in JSS1 A or generate invoices for all JSS1 A students + demo set
            $jss1Students = Student::query()
                ->forSchool($school)
                ->where('class_id', $jss1A->getKey())
                ->orderBy('id')
                ->get();

            if ($jss1Students->isNotEmpty()) {
                $feeService->assignDiscountToStudent($jss1Students->first()->getKey(), $siblingDiscount->getKey(), $admin?->getKey());
            }

            // 3. Generate invoices for all JSS1 A students (and additional school students if needed for 10 total demo invoices)
            $feeService->generateInvoicesForClass($jss1A->getKey(), $term->getKey(), $admin?->getKey());

            $invoices = Invoice::query()
                ->forSchool($school)
                ->where('term_id', $term->getKey())
                ->orderBy('id')
                ->get();

            // Create mix of verified full payments (cash + paystack), partial payments, and unpaid invoices
            foreach ($invoices as $idx => $invoice) {
                if ($invoice->payments()->exists()) {
                    continue;
                }

                if ($idx < 5) {
                    // Verified full payments (mix cash & paystack)
                    $method = $idx % 2 === 0 ? 'cash' : 'paystack';
                    $payment = $feeService->recordPayment(
                        invoiceId: $invoice->getKey(),
                        amountKobo: (int) $invoice->balance_kobo,
                        method: $method === 'paystack' ? 'bank_transfer' : 'cash',
                        reference: sprintf('DEMO-FULL-%04d', $idx + 1),
                    );
                    if ($method === 'paystack') {
                        $payment->update(['method' => 'paystack']);
                    }
                    $feeService->verifyPayment($payment->getKey(), $admin);
                } elseif ($idx < 8) {
                    // Partial verified payments (half of balance)
                    $halfKobo = intdiv((int) $invoice->balance_kobo, 2);
                    if ($halfKobo > 0) {
                        $payment = $feeService->recordPayment(
                            invoiceId: $invoice->getKey(),
                            amountKobo: $halfKobo,
                            method: 'bank_transfer',
                            reference: sprintf('DEMO-PART-%04d', $idx + 1),
                        );
                        $feeService->verifyPayment($payment->getKey(), $admin);
                    }
                }
                // Remaining invoices stay unpaid
            }

            // 4. Create 5 demo expenses (integer kobo)
            if (Expense::query()->forSchool($school)->count() < 5) {
                $expenses = [
                    ['category' => 'Salary', 'amount_kobo' => 45000000, 'description' => 'Monthly teaching staff salaries'],
                    ['category' => 'Maintenance', 'amount_kobo' => 3500000, 'description' => 'Classroom roof and generator servicing'],
                    ['category' => 'Stationery', 'amount_kobo' => 1250000, 'description' => 'Markers, chalk, and examination booklets'],
                    ['category' => 'Utilities', 'amount_kobo' => 2800000, 'description' => 'Electricity and campus water bills'],
                    ['category' => 'Other', 'amount_kobo' => 950000, 'description' => 'First aid supplies and sports kits'],
                ];

                foreach ($expenses as $idx => $exp) {
                    Expense::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'category' => $exp['category'],
                        'amount_kobo' => $exp['amount_kobo'],
                        'description' => $exp['description'],
                        'spent_by' => $admin?->getKey(),
                        'approved_by' => $admin?->getKey(),
                        'expense_date' => now()->subDays(5 - $idx)->toDateString(),
                    ]);
                }
            }
        });
    }
}
