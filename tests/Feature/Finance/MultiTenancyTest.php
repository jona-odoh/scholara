<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;

it('isolates invoices strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);
    $academicsService = app(AcademicsService::class);
    $feeService = app(FeeService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'Finance School A'],
        adminData: ['name' => 'Admin A', 'email' => 'fin-a@school.test', 'password' => 'password123'],
    );
    $schoolB = $schoolService->create(
        data: ['name' => 'Finance School B'],
        adminData: ['name' => 'Admin B', 'email' => 'fin-b@school.test', 'password' => 'password123'],
    );

    $invoices = [];
    foreach ([$schoolA, $schoolB] as $idx => $school) {
        $year = AcademicYear::factory()->forSchool($school)->create();
        $term = $academicsService->createTerm([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'starts_at' => '2026-09-07',
            'ends_at' => '2026-12-18',
            'is_current' => true,
        ]);
        $class = SchoolClass::factory()->forSchool($school)->create();
        $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
        $feeService->createFeeStructure([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'term_id' => $term->id,
            'name' => 'Tuition',
            'amount_kobo' => 5000000,
        ]);
        $invoices[$idx] = $feeService->generateInvoiceForStudent($student->id, $term->id);
    }

    [$invoiceA, $invoiceB] = $invoices;
    $adminB = User::query()->forSchool($schoolB)->where('email', 'fin-b@school.test')->first();

    app(TenantContext::class)->runFor($schoolB->id, function () use ($invoiceA, $invoiceB): void {
        expect(Invoice::query()->pluck('id')->all())->toBe([$invoiceB->id])
            ->and(Invoice::query()->find($invoiceA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/invoices')
        ->assertSuccessful()
        ->assertSee($invoiceB->invoice_no)
        ->assertDontSee($invoiceA->invoice_no);

    $this->actingAs($adminB)->get('/admin/fee-structures')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/payments')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/expenses')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/discounts')->assertSuccessful();
});
