<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Result;
use App\Modules\Parity\Models\ExamSchedule;
use App\Modules\Parity\Models\Section;
use App\Modules\Parity\Services\BroadsheetService;
use App\Modules\Parity\Services\ExamOperationsService;
use App\Modules\Parity\Services\LiveClassService;
use App\Modules\Parity\Services\ReportsService;
use Illuminate\Validation\ValidationException;

it('generates section-filtered broadsheets, seat numbers, all 20 reports, and validates live class URLs', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $teacher = User::factory()->forSchool($school)->create();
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
    $secA = Section::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'name' => 'A',
        'capacity' => 30,
        'teacher_id' => $teacher->id,
    ]);
    $math = Subject::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'name' => 'Mathematics',
        'code' => 'MTH101',
        'department' => 'Science',
        'is_core' => true,
    ]);

    $s1 = Student::factory()->forSchool($school)->create(['class_id' => $class->id, 'section_id' => $secA->id, 'created_by' => $teacher->id]);
    Result::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $s1->id,
        'term_id' => $term->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'total' => 88,
        'grade' => 'A',
    ]);

    // 1. Broadsheet & Merit List
    $broadsheet = app(BroadsheetService::class)->generateMasterBroadsheet($class->id, $secA->id, $term->id);
    expect($broadsheet['rows'])->toHaveCount(1)
        ->and($broadsheet['rows'][0]['average'])->toBe(88.0)
        ->and($broadsheet['rows'][0]['position'])->toBe(1);

    // 2. Exam Seat Numbers
    $schedule = ExamSchedule::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'date' => now()->addWeek()->toDateString(),
        'start_time' => '09:00:00',
        'end_time' => '11:00:00',
        'hall' => 'Hall A',
        'seat_prefix' => 'JSS1',
    ]);
    $seats = app(ExamOperationsService::class)->generateSeatNumbers($schedule->id, $secA->id);
    expect($seats[$s1->id])->toBe('JSS1-001');

    // 3. All 20 Reports run cleanly
    $reportsService = app(ReportsService::class);
    expect(ReportsService::CATALOG)->toHaveCount(20);
    foreach (array_keys(ReportsService::CATALOG) as $reportKey) {
        $out = $reportsService->generate($reportKey, $school->id);
        expect($out)->toHaveKeys(['title', 'columns', 'rows', 'summary']);
    }

    // 4. LiveClassService validates Zoom / Google Meet URL
    $liveService = app(LiveClassService::class);
    expect(fn () => $liveService->createLiveClass([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher->id,
        'title' => 'Invalid Link',
        'platform' => 'zoom',
        'meeting_url' => 'https://evil-site.example.com/phish',
        'scheduled_at' => now()->addDay(),
    ]))->toThrow(ValidationException::class);

    $live = $liveService->createLiveClass([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'teacher_id' => $teacher->id,
        'title' => 'Valid Meet Session',
        'platform' => 'google_meet',
        'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        'scheduled_at' => now()->addDay(),
    ]);
    expect($live->platform)->toBe('google_meet');
});
