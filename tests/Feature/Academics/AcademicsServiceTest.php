<?php

use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Validation\ValidationException;

it('creates terms and ensures only one is_current term per school', function (): void {
    $schoolA = app(SchoolService::class)->create(['name' => 'Summit School']);
    $schoolB = app(SchoolService::class)->create(['name' => 'Valley School']);
    $yearA = AcademicYear::factory()->forSchool($schoolA)->create();
    $yearB = AcademicYear::factory()->forSchool($schoolB)->create();

    $service = app(AcademicsService::class);

    $termA1 = $service->createTerm([
        'school_id' => $schoolA->id,
        'academic_year_id' => $yearA->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $termB1 = $service->createTerm([
        'school_id' => $schoolB->id,
        'academic_year_id' => $yearB->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $termA2 = $service->createTerm([
        'school_id' => $schoolA->id,
        'academic_year_id' => $yearA->id,
        'name' => 'Second Term',
        'starts_at' => '2027-01-11',
        'ends_at' => '2027-04-09',
        'is_current' => false,
    ]);

    $service->setCurrentTerm($termA2);

    expect($termA1->fresh()->is_current)->toBeFalse()
        ->and($termA2->fresh()->is_current)->toBeTrue()
        ->and($termB1->fresh()->is_current)->toBeTrue();
});

it('assigns teacher to class subject and prevents duplicates or non-teacher users', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Crestwood High']);
    $service = app(AcademicsService::class);

    $class = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $subject = Subject::factory()->forSchool($school)->create(['name' => 'Mathematics', 'code' => 'MTH101']);

    $teacher = User::factory()->forSchool($school)->create();
    $nonTeacher = User::factory()->forSchool($school)->create();

    app(TenantContext::class)->runFor($school->id, function () use ($teacher): void {
        $teacher->assignRole('teacher');
    });

    // Rejects user without teacher role
    expect(fn () => $service->assignTeacherToClassSubject($class, $subject, $nonTeacher))
        ->toThrow(ValidationException::class);

    // Assigns valid teacher
    $assignment = $service->assignTeacherToClassSubject($class, $subject, $teacher);
    expect($assignment->teacher_id)->toBe($teacher->id);

    // Prevents duplicate class+subject assignment
    expect(fn () => $service->assignTeacherToClassSubject($class, $subject, $teacher))
        ->toThrow(ValidationException::class);
});

it('prevents class clashes, teacher clashes, and invalid time ranges in timetable slots', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Meridian Academy']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    $service = app(AcademicsService::class);

    $term = $service->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class1 = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $class2 = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'B']);
    $math = Subject::factory()->forSchool($school)->create(['name' => 'Mathematics', 'code' => 'MTH101']);
    $english = Subject::factory()->forSchool($school)->create(['name' => 'English', 'code' => 'ENG101']);
    $teacher1 = User::factory()->forSchool($school)->create();
    $teacher2 = User::factory()->forSchool($school)->create();

    // Invalid time range (ends_at <= starts_at)
    expect(fn () => $service->createTimetableSlot([
        'school_id' => $school->id,
        'class_id' => $class1->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher1->id,
        'day_of_week' => 'Mon',
        'period' => 1,
        'starts_at' => '09:00',
        'ends_at' => '08:30',
        'term_id' => $term->id,
    ]))->toThrow(ValidationException::class);

    // Valid slot
    $slot = $service->createTimetableSlot([
        'school_id' => $school->id,
        'class_id' => $class1->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher1->id,
        'day_of_week' => 'Mon',
        'period' => 1,
        'starts_at' => '08:00',
        'ends_at' => '08:45',
        'term_id' => $term->id,
    ]);
    expect($slot->exists)->toBeTrue();

    // Class clash: same class, same day + period, different subject & teacher
    expect(fn () => $service->createTimetableSlot([
        'school_id' => $school->id,
        'class_id' => $class1->id,
        'subject_id' => $english->id,
        'teacher_id' => $teacher2->id,
        'day_of_week' => 'Mon',
        'period' => 1,
        'starts_at' => '08:00',
        'ends_at' => '08:45',
        'term_id' => $term->id,
    ]))->toThrow(ValidationException::class);

    // Teacher clash: different class, same day + period, same teacher
    expect(fn () => $service->createTimetableSlot([
        'school_id' => $school->id,
        'class_id' => $class2->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher1->id,
        'day_of_week' => 'Mon',
        'period' => 1,
        'starts_at' => '08:00',
        'ends_at' => '08:45',
        'term_id' => $term->id,
    ]))->toThrow(ValidationException::class);
});

it('calculates syllabus coverage percentage from approved lesson plans over 14 weeks', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Sterling Academy']);
    $year = AcademicYear::factory()->forSchool($school)->create();
    $service = app(AcademicsService::class);

    $term = $service->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $class = SchoolClass::factory()->forSchool($school)->create();
    $subject = Subject::factory()->forSchool($school)->create();
    $teacher = User::factory()->forSchool($school)->create();

    for ($week = 1; $week <= 7; $week++) {
        LessonPlan::query()->forSchool($school)->create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'term_id' => $term->id,
            'week' => $week,
            'topic' => "Week {$week} Topic",
            'objectives' => 'Objectives',
            'status' => 'approved',
        ]);
    }

    // Draft plan should NOT count toward coverage
    LessonPlan::query()->forSchool($school)->create([
        'school_id' => $school->id,
        'teacher_id' => $teacher->id,
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'term_id' => $term->id,
        'week' => 8,
        'topic' => 'Week 8 Draft',
        'objectives' => 'Objectives',
        'status' => 'draft',
    ]);

    app(TenantContext::class)->runFor($school->id, function () use ($service, $teacher, $subject, $class, $term): void {
        expect($service->getSyllabusCoverage($teacher, $subject, $class, $term))->toBe(50.0);
    });
});
