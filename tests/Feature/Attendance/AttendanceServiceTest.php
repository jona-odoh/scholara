<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Models\NotificationLog;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

it('marks bulk attendance, upserts duplicates without creating extra rows, and rejects future dates', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Maple Grove School']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $parent = User::factory()->forSchool($school)->create();
    $student1 = Student::factory()->forSchool($school)->create(['class_id' => $class->id, 'parent_id' => $parent->id]);
    $student2 = Student::factory()->forSchool($school)->create(['class_id' => $class->id, 'parent_id' => $parent->id]);

    $service = app(AttendanceService::class);
    $today = now()->toDateString();

    // Reject future date
    expect(fn () => $service->markBulk($class->id, now()->addDay()->toDateString(), [
        $student1->id => 'present',
    ]))->toThrow(ValidationException::class);

    // Mark bulk attendance
    $count = $service->markBulk($class->id, $today, [
        $student1->id => 'present',
        $student2->id => 'absent',
    ]);

    expect($count)->toBe(2)
        ->and(Attendance::query()->forSchool($school)->count())->toBe(2);

    // Absent status triggers queued NotifyParentJob -> NotificationLog
    expect(NotificationLog::query()->forSchool($school)->where('user_id', $parent->id)->count())->toBe(1);

    // Marking again for the same date updates rather than duplicates
    $service->markBulk($class->id, $today, [
        $student1->id => 'present',
        $student2->id => 'present',
    ]);

    expect(Attendance::query()->forSchool($school)->count())->toBe(2)
        ->and(Attendance::query()->forSchool($school)->where('student_id', $student2->id)->first()->status)->toBe('present');
});

it('calculates attendance percentage accurately and identifies chronic absentees below threshold', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Cedar Academy']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $regularStudent = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $chronicStudent = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $unmarkedStudent = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);

    $service = app(AttendanceService::class);

    // Unmarked student defaults to 100%
    expect($service->getAttendancePercentage($unmarkedStudent->id, $term->id))->toBe(100.0);

    // Regular student: 4 present + 1 absent = 80%
    for ($d = 1; $d <= 4; $d++) {
        $service->markSingle($regularStudent->id, now()->subDays($d)->toDateString(), 'present');
    }
    $service->markSingle($regularStudent->id, now()->subDays(5)->toDateString(), 'absent');

    // Chronic student: 2 present + 1 late (0.5) + 2 absent = 2.5 / 5 = 50%
    $service->markSingle($chronicStudent->id, now()->subDays(1)->toDateString(), 'present');
    $service->markSingle($chronicStudent->id, now()->subDays(2)->toDateString(), 'present');
    $service->markSingle($chronicStudent->id, now()->subDays(3)->toDateString(), 'late');
    $service->markSingle($chronicStudent->id, now()->subDays(4)->toDateString(), 'absent');
    $service->markSingle($chronicStudent->id, now()->subDays(5)->toDateString(), 'absent');

    expect($service->getAttendancePercentage($regularStudent->id, $term->id))->toBe(80.0)
        ->and($service->getAttendancePercentage($chronicStudent->id, $term->id))->toBe(50.0);

    app(TenantContext::class)->runFor($school->id, function () use ($service, $term, $chronicStudent, $regularStudent): void {
        $chronicIds = $service->getChronicAbsentees($term->id, 70.0)->pluck('student.id')->all();

        expect($chronicIds)->toContain($chronicStudent->id)
            ->and($chronicIds)->not->toContain($regularStudent->id);
    });
});

it('scans QR attendance via Sanctum-protected API for teachers only', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'QrTech High']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $teacher = User::factory()->forSchool($school)->create();
    $parent = User::factory()->forSchool($school)->create();

    app(TenantContext::class)->runFor($school->id, function () use ($teacher, $parent): void {
        $teacher->assignRole('teacher');
        $parent->assignRole('parent');
    });

    $qr = app(AttendanceService::class)->generateQrForStudent($student);

    // Unauthenticated rejected
    $this->postJson('/api/v1/attendance/scan', ['qr' => $qr, 'status' => 'present'])
        ->assertUnauthorized();

    // Parent rejected
    Sanctum::actingAs($parent);
    $this->postJson('/api/v1/attendance/scan', ['qr' => $qr, 'status' => 'present'])
        ->assertForbidden();

    // Teacher succeeds
    Sanctum::actingAs($teacher);
    $this->postJson('/api/v1/attendance/scan', ['qr' => $qr, 'status' => 'present'])
        ->assertSuccessful()
        ->assertJsonPath('student_name', $student->full_name)
        ->assertJsonPath('status', 'present');
});
