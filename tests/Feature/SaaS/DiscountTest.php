<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Services\FeeService;
use App\Modules\SaaS\Models\FeeDiscount;

it('applies a 20% student fee discount accurately in integer kobo during invoice generation', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();

    $year = AcademicYear::factory()->forSchool($school)->create(['is_current' => true]);
    $term = Term::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);
    $class = SchoolClass::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'JSS1',
        'arm' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);
    $student = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'created_by' => $admin->id,
    ]);

    $feeService = app(FeeService::class);
    $feeService->createFeeStructure([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 10000000, // ₦100,000
        'is_mandatory' => true,
        'is_active' => true,
    ]);

    FeeDiscount::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'type' => 'scholarship',
        'percentage' => 20,
        'reason' => 'Merit 20% waiver',
        'approved_by' => $admin->id,
    ]);

    $invoice = $feeService->generateInvoiceForStudent($student->id, $term->id, $admin->id);

    expect($invoice->total_kobo)->toBe(10000000)
        ->and($invoice->discount_kobo)->toBe(2000000)
        ->and($invoice->balance_kobo)->toBe(8000000);
});
