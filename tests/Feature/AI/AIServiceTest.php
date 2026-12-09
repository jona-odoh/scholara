<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Services\AIService;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Result;

it('detects at-risk students without duplicates, generates deterministic remarks, and answers grounded AI chat queries', function (): void {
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

    $atRiskStudent = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'created_by' => $admin->id,
        'status' => 'active',
    ]);

    $goodStudent = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'created_by' => $admin->id,
        'status' => 'active',
    ]);

    // At-risk student: 50% attendance (2 absent, 2 present) + 35 avg score
    for ($d = 1; $d <= 4; $d++) {
        Attendance::query()->forSchool($school->id)->create([
            'school_id' => $school->id,
            'student_id' => $atRiskStudent->id,
            'class_id' => $class->id,
            'term_id' => $term->id,
            'date' => now()->subDays($d)->toDateString(),
            'status' => $d <= 2 ? 'absent' : 'present',
            'marked_by' => $admin->id,
        ]);

        Attendance::query()->forSchool($school->id)->create([
            'school_id' => $school->id,
            'student_id' => $goodStudent->id,
            'class_id' => $class->id,
            'term_id' => $term->id,
            'date' => now()->subDays($d)->toDateString(),
            'status' => 'present',
            'marked_by' => $admin->id,
        ]);
    }

    Result::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $atRiskStudent->id,
        'term_id' => $term->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'total' => 30,
        'grade' => 'E',
    ]);
    Result::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $atRiskStudent->id,
        'term_id' => $term->id,
        'class_id' => $class->id,
        'subject_id' => $english->id,
        'total' => 40,
        'grade' => 'D',
    ]);

    Result::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $goodStudent->id,
        'term_id' => $term->id,
        'class_id' => $class->id,
        'subject_id' => $math->id,
        'total' => 85,
        'grade' => 'A',
    ]);

    $aiService = app(AIService::class);

    // 1. detectAtRiskStudents creates critical insight for low attendance + low score, NOT for good student
    $detected = $aiService->detectAtRiskStudents($school->id, $term->id);
    expect($detected->count())->toBe(1)
        ->and($detected->first()->related_id)->toBe($atRiskStudent->id)
        ->and($detected->first()->severity)->toBe('critical')
        ->and($detected->first()->confidence_score)->toBe(0.9)
        ->and($detected->first()->title)->toContain('AI Suggestion');

    // 2. Re-running does NOT duplicate unactioned insight
    $secondRun = $aiService->detectAtRiskStudents($school->id, $term->id);
    expect($secondRun->count())->toBe(0)
        ->and(AiInsight::query()->forSchool($school->id)->count())->toBe(1);

    // 3. generateTeacherRemark templates: 85 avg vs 35 avg
    $goodRemark = $aiService->generateTeacherRemark($goodStudent->id, $term->id);
    expect($goodRemark['remark'])->toBe('Excellent performance, keep it up.');

    $lowRemark = $aiService->generateTeacherRemark($atRiskStudent->id, $term->id);
    expect($lowRemark['remark'])->toContain('Needs support in Mathematics and English')
        ->and($lowRemark['remark'])->toContain('Attendance is 50%');

    // 4. askScholaraAI answers "how many students" accurately and does not hallucinate on unknown question
    $countLog = $aiService->askScholaraAI('How many students do we have?', $admin->id);
    expect($countLog)->toBeInstanceOf(AiChatLog::class)
        ->and($countLog->answer)->toContain('2 active student(s)');

    $unknownLog = $aiService->askScholaraAI('What is the capital of Mars?', $admin->id);
    expect($unknownLog->answer)->toContain('I can help with student count, fees owed, attendance today, and top performers')
        ->and($unknownLog->context['intent'])->toBe('unknown');
});
