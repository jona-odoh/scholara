<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Hostel\Models\Hostel;
use App\Modules\Hostel\Services\HostelService;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Services\LibraryService;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use App\Modules\Transport\Models\BusRoute;
use App\Modules\Transport\Services\TransportService;

it('isolates Timetable, Library, Transport, and Hostel records strictly by school_id', function (): void {
    $schoolA = School::factory()->create(['name' => 'School A']);
    $schoolB = School::factory()->create(['name' => 'School B']);

    app(TenantContext::class)->setSchoolId($schoolA->id);

    $classA = SchoolClass::query()->forSchool($schoolA->id)->create([
        'school_id' => $schoolA->id,
        'name' => 'JSS1',
        'arm' => 'A',
        'capacity' => 30,
        'status' => 'active',
    ]);
    $subjectA = Subject::query()->forSchool($schoolA->id)->create([
        'school_id' => $schoolA->id,
        'name' => 'Mathematics',
        'code' => 'MTH101',
        'department' => 'Science',
        'is_core' => true,
    ]);
    $teacherA = User::factory()->forSchool($schoolA)->create();

    app(TimetableService::class)->createSlot([
        'school_id' => $schoolA->id,
        'class_id' => $classA->id,
        'subject_id' => $subjectA->id,
        'teacher_id' => $teacherA->id,
        'day_of_week' => 'mon',
        'start_time' => '08:00',
        'end_time' => '09:00',
    ]);

    app(LibraryService::class)->addBook([
        'school_id' => $schoolA->id,
        'title' => 'School A Exclusive Book',
        'author' => 'Author A',
        'copies_total' => 3,
    ]);

    app(TransportService::class)->createRoute([
        'school_id' => $schoolA->id,
        'route_name' => 'School A Route',
        'pickup_points' => [['name' => 'Stop 1', 'time' => '07:00', 'fee_kobo' => 1500000]],
    ]);

    app(HostelService::class)->createHostel([
        'school_id' => $schoolA->id,
        'name' => 'School A Hostel',
        'gender' => 'male',
        'capacity' => 20,
    ]);

    // Switch tenant context to School B — zero School A records should leak
    app(TenantContext::class)->setSchoolId($schoolB->id);

    expect(TimetableSlot::query()->count())->toBe(0)
        ->and(Book::query()->count())->toBe(0)
        ->and(BusRoute::query()->count())->toBe(0)
        ->and(Hostel::query()->count())->toBe(0);

    // Switching back to School A shows all 4
    app(TenantContext::class)->setSchoolId($schoolA->id);

    expect(TimetableSlot::query()->count())->toBe(1)
        ->and(Book::query()->count())->toBe(1)
        ->and(BusRoute::query()->count())->toBe(1)
        ->and(Hostel::query()->count())->toBe(1);
});
