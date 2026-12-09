<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Finance\Services\FeeService;

it('stores all money strictly as integer kobo and formats kobo to Naira accurately', function (): void {
    expect(FeeService::formatKobo(5000000))->toBe('₦50,000.00')
        ->and(FeeService::formatKobo(650000))->toBe('₦6,500.00')
        ->and(FeeService::formatKobo(0))->toBe('₦0.00');

    $school = app(SchoolService::class)->create(['name' => 'Kobo Precision Academy']);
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

    $fee = app(FeeService::class)->createFeeStructure([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
    ]);

    expect($fee->amount_kobo)->toBeInt()->toBe(5000000);
});
