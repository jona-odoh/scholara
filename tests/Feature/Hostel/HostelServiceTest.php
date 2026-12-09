<?php

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Hostel\Services\HostelService;
use Illuminate\Validation\ValidationException;

it('enforces hostel gender matching, room capacity limits, and vacating decrements occupants', function (): void {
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

    $boy1 = Student::factory()->forSchool($school)->create(['gender' => 'male', 'created_by' => $admin->id]);
    $boy2 = Student::factory()->forSchool($school)->create(['gender' => 'male', 'created_by' => $admin->id]);
    $girl = Student::factory()->forSchool($school)->create(['gender' => 'female', 'created_by' => $admin->id]);

    $service = app(HostelService::class);

    $boysHostel = $service->createHostel([
        'school_id' => $school->id,
        'name' => 'Boys Hostel A',
        'gender' => 'male',
        'capacity' => 10,
    ]);

    $room = $service->createRoom([
        'school_id' => $school->id,
        'hostel_id' => $boysHostel->id,
        'room_no' => 'A101',
        'capacity' => 1,
    ]);

    // Wrong gender throws
    expect(fn () => $service->allocateRoom($girl->id, $room->id, $term->id))
        ->toThrow(ValidationException::class);

    // Valid allocation fills room
    $allocation = $service->allocateRoom($boy1->id, $room->id, $term->id, 'Bed 1');
    expect($allocation->status)->toBe('active')
        ->and($room->refresh()->occupants_count)->toBe(1)
        ->and($room->status)->toBe('full');

    // Full room throws
    expect(fn () => $service->allocateRoom($boy2->id, $room->id, $term->id))
        ->toThrow(ValidationException::class);

    // Vacate decrements occupants and reopens room
    $vacated = $service->vacateRoom($allocation->id);
    expect($vacated->status)->toBe('vacated')
        ->and($vacated->vacated_at)->not->toBeNull()
        ->and($room->refresh()->occupants_count)->toBe(0)
        ->and($room->status)->toBe('available');
});
