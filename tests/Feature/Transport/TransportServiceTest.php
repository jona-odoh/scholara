<?php

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Transport\Services\TransportService;

it('subscribes a student to a route with correct integer kobo fee and generates an invoice', function (): void {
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

    $student = Student::factory()->forSchool($school)->create(['created_by' => $admin->id]);
    $service = app(TransportService::class);

    $route = $service->createRoute([
        'school_id' => $school->id,
        'route_name' => 'Lekki Route',
        'vehicle_plate' => 'LND-101AA',
        'capacity' => 25,
        'pickup_points' => [
            ['name' => 'Lekki Phase 1 Gate', 'time' => '06:30', 'fee_kobo' => 2500000],
            ['name' => 'Chevron Roundabout', 'time' => '06:50', 'fee_kobo' => 3000000],
        ],
    ]);

    $subscription = $service->subscribeStudent(
        studentId: $student->id,
        routeId: $route->id,
        pickupPoint: 'Chevron Roundabout',
        termId: $term->id,
    );

    expect($subscription->fee_kobo)->toBe(3000000)
        ->and($subscription->status)->toBe('active')
        ->and($service->getStudentsOnRoute($route->id, $term->id)->count())->toBe(1);

    $invoice = Invoice::query()
        ->forSchool($school->id)
        ->where('student_id', $student->id)
        ->where('term_id', $term->id)
        ->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->total_kobo)->toBe(3000000)
        ->and($invoice->balance_kobo)->toBe(3000000);
});
