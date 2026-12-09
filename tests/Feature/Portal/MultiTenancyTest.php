<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Finance\Services\FeeService;

it('prevents a parent from School A from accessing School B student portal data', function (): void {
    $schoolService = app(SchoolService::class);
    $schoolA = $schoolService->create(['name' => 'Portal School A']);
    $schoolB = $schoolService->create(['name' => 'Portal School B']);

    $yearB = AcademicYear::factory()->forSchool($schoolB)->create();
    $termB = app(AcademicsService::class)->createTerm([
        'school_id' => $schoolB->id,
        'academic_year_id' => $yearB->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);
    $classB = SchoolClass::factory()->forSchool($schoolB)->create();

    $parentA = User::factory()->forSchool($schoolA)->create();
    $parentB = User::factory()->forSchool($schoolB)->create();

    app(TenantContext::class)->runFor($schoolA->id, fn () => $parentA->assignRole('parent'));
    app(TenantContext::class)->runFor($schoolB->id, fn () => $parentB->assignRole('parent'));

    $studentB = Student::factory()->forSchool($schoolB)->create([
        'class_id' => $classB->id,
        'parent_id' => $parentB->id,
    ]);

    $feeService = app(FeeService::class);
    $feeService->createFeeStructure([
        'school_id' => $schoolB->id,
        'class_id' => $classB->id,
        'term_id' => $termB->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
    ]);
    $invoiceB = $feeService->generateInvoiceForStudent($studentB->id, $termB->id);

    $cardB = ReportCard::query()->forSchool($schoolB)->create([
        'school_id' => $schoolB->id,
        'student_id' => $studentB->id,
        'term_id' => $termB->id,
        'class_id' => $classB->id,
        'average' => 75,
        'position' => 1,
        'total_students' => 1,
        'attendance_percentage' => 100,
        'is_published' => true,
    ]);

    // Parent A cannot switch to, view, pay for, or download School B student data
    $this->actingAs($parentA)->get(route('portal.children.switch', $studentB->id))->assertForbidden();
    $this->actingAs($parentA)->get(route('portal.report-card.download', $cardB->id))->assertForbidden();
    $this->actingAs($parentA)->post(route('portal.fees.pay'), ['invoice_id' => $invoiceB->id])->assertNotFound();
});
