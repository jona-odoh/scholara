<?php

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;

it('computes dashboard stats and fee collection rate accurately', function (): void {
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

    $s1 = Student::factory()->forSchool($school)->create(['created_by' => $admin->id, 'status' => 'active']);
    $s2 = Student::factory()->forSchool($school)->create(['created_by' => $admin->id, 'status' => 'active']);

    // Invoice 1: ₦100,000 total, ₦100,000 paid
    $inv1 = Invoice::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $s1->id,
        'term_id' => $term->id,
        'invoice_no' => 'INV-2026-TEST01',
        'total_kobo' => 10000000,
        'discount_kobo' => 0,
        'paid_kobo' => 10000000,
        'balance_kobo' => 0,
        'status' => 'paid',
        'due_date' => now()->addDays(10)->toDateString(),
        'created_by' => $admin->id,
    ]);

    Payment::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'invoice_id' => $inv1->id,
        'student_id' => $s1->id,
        'amount_kobo' => 10000000,
        'method' => 'cash',
        'reference' => 'REF-TEST-001',
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'paid_at' => now(),
    ]);

    // Invoice 2: ₦100,000 total, ₦50,000 paid, ₦50,000 balance -> overall 150k / 200k = 75%
    Invoice::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $s2->id,
        'term_id' => $term->id,
        'invoice_no' => 'INV-2026-TEST02',
        'total_kobo' => 10000000,
        'discount_kobo' => 0,
        'paid_kobo' => 5000000,
        'balance_kobo' => 5000000,
        'status' => 'partial',
        'due_date' => now()->addDays(10)->toDateString(),
        'created_by' => $admin->id,
    ]);

    $analytics = app(AnalyticsService::class);
    $stats = $analytics->getDashboardStats($school->id);
    $collectionRate = $analytics->getFeeCollectionRate($school->id, $term->id);

    expect($stats['total_students'])->toBe(2)
        ->and($stats['revenue_this_term_kobo'])->toBe(10000000)
        ->and($stats['outstanding_fees_kobo'])->toBe(5000000)
        ->and($collectionRate)->toBe(75.0);
});
