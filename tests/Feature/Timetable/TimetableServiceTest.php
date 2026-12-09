<?php

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use Illuminate\Validation\ValidationException;

function makeTimetableFixtures(): array
{
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);

    $classA = SchoolClass::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'JSS1',
        'arm' => 'A',
        'capacity' => 30,
        'room' => 'Room 101',
        'status' => 'active',
    ]);

    $classB = SchoolClass::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'JSS1',
        'arm' => 'B',
        'capacity' => 30,
        'room' => 'Room 102',
        'status' => 'active',
    ]);

    $math = Subject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'Mathematics',
        'code' => 'MTH101',
        'department' => 'Science',
        'is_core' => true,
    ]);

    $english = Subject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'English',
        'code' => 'ENG101',
        'department' => 'Arts',
        'is_core' => true,
    ]);

    $teacher1 = User::factory()->forSchool($school)->create();
    $teacher2 = User::factory()->forSchool($school)->create();

    return [$school, $classA, $classB, $math, $english, $teacher1, $teacher2];
}

it('throws when double-booking a teacher or class or room, and auto-generates clash-free slots', function (): void {
    [$school, $classA, $classB, $math, $english, $teacher1, $teacher2] = makeTimetableFixtures();
    $service = app(TimetableService::class);

    $slot = $service->createSlot([
        'school_id' => $school->id,
        'class_id' => $classA->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher1->id,
        'day_of_week' => 'mon',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'room' => 'Room 101',
    ]);

    expect($slot)->toBeInstanceOf(TimetableSlot::class);

    // Double-booking teacher throws
    expect(fn () => $service->createSlot([
        'school_id' => $school->id,
        'class_id' => $classB->id,
        'subject_id' => $english->id,
        'teacher_id' => $teacher1->id,
        'day_of_week' => 'mon',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'room' => 'Room 102',
    ]))->toThrow(ValidationException::class);

    // Double-booking class throws
    expect(fn () => $service->createSlot([
        'school_id' => $school->id,
        'class_id' => $classA->id,
        'subject_id' => $english->id,
        'teacher_id' => $teacher2->id,
        'day_of_week' => 'mon',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'room' => 'Room 103',
    ]))->toThrow(ValidationException::class);

    // Double-booking room throws
    expect(fn () => $service->createSlot([
        'school_id' => $school->id,
        'class_id' => $classB->id,
        'subject_id' => $english->id,
        'teacher_id' => $teacher2->id,
        'day_of_week' => 'mon',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'room' => 'Room 101',
    ]))->toThrow(ValidationException::class);

    // Auto-generate assigns 2 slots/week per ClassSubject without clashes
    ClassSubject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'class_id' => $classB->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher1->id,
    ]);
    ClassSubject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'class_id' => $classB->id,
        'subject_id' => $english->id,
        'teacher_id' => $teacher2->id,
    ]);

    $generated = $service->autoGenerateTimetable($classB->id, $school->id);
    expect($generated)->toBe(4);

    $grouped = $service->getTimetableForClass($classB->id, $school->id);
    expect(collect($grouped)->flatten()->count())->toBe(4);
});
