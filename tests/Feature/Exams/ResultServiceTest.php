<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Exams\Services\ReportCardService;
use App\Modules\Exams\Services\ResultService;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

it('validates score bounds, computes totals/grades, handles ties in ranking, locks after publish, unlocks on unpublish, and promotes >= 50 only with confirmation', function (): void {
    expect(ResultService::grade(70))->toBe('A')
        ->and(ResultService::grade(65))->toBe('B')
        ->and(ResultService::grade(55))->toBe('C')
        ->and(ResultService::grade(45))->toBe('D')
        ->and(ResultService::grade(35))->toBe('E')
        ->and(ResultService::grade(20))->toBe('F');

    $school = app(SchoolService::class)->create(
        data: ['name' => 'Apex Exams Academy'],
        adminData: ['name' => 'Principal Admin', 'email' => 'principal@apex.test', 'password' => 'password123'],
    );
    $year = AcademicYear::factory()->forSchool($school)->create();
    $term = app(AcademicsService::class)->createTerm([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => '2026-09-07',
        'ends_at' => '2026-12-18',
        'is_current' => true,
    ]);

    $jss1 = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS1', 'arm' => 'A']);
    $jss2 = SchoolClass::factory()->forSchool($school)->create(['name' => 'JSS2', 'arm' => 'A']);
    $math = Subject::factory()->forSchool($school)->create(['name' => 'Mathematics', 'code' => 'MTH101']);
    $admin = User::query()->forSchool($school)->where('email', 'principal@apex.test')->first();

    $s1 = Student::factory()->forSchool($school)->create(['class_id' => $jss1->id]);
    $s2 = Student::factory()->forSchool($school)->create(['class_id' => $jss1->id]);
    $s3 = Student::factory()->forSchool($school)->create(['class_id' => $jss1->id]);

    $service = app(ResultService::class);
    $ca1 = $service->createAssessment($term->id, $jss1->id, $math->id, 'ca1', 20, $admin->id);
    $ca2 = $service->createAssessment($term->id, $jss1->id, $math->id, 'ca2', 20, $admin->id);
    $exam = $service->createAssessment($term->id, $jss1->id, $math->id, 'exam', 60, $admin->id);

    // Reject score exceeding max_score
    expect(fn () => $service->enterScore($ca1->id, $s1->id, 25, $admin))
        ->toThrow(ValidationException::class);

    // Tie: s1 & s2 both score 70 (A), s3 scores 45 (D)
    $service->enterScore($ca1->id, $s1->id, 15, $admin);
    $service->enterScore($ca2->id, $s1->id, 15, $admin);
    $service->enterScore($exam->id, $s1->id, 40, $admin);

    $service->enterScore($ca1->id, $s2->id, 15, $admin);
    $service->enterScore($ca2->id, $s2->id, 15, $admin);
    $service->enterScore($exam->id, $s2->id, 40, $admin);

    $service->enterScore($ca1->id, $s3->id, 10, $admin);
    $service->enterScore($ca2->id, $s3->id, 10, $admin);
    $service->enterScore($exam->id, $s3->id, 25, $admin);

    $service->calculateClassResults($jss1->id, $term->id);
    $positions = $service->calculatePositions($jss1->id, $term->id);

    expect($positions[$s1->id]['position'])->toBe(1)
        ->and($positions[$s2->id]['position'])->toBe(1)
        ->and($positions[$s3->id]['position'])->toBe(3);

    // Publish locks scores
    $service->publishResults($jss1->id, $term->id, $admin, generatePdfs: false);

    expect(fn () => $service->enterScore($ca1->id, $s1->id, 18, $admin, 'Late edit'))
        ->toThrow(ValidationException::class, 'Result locked');

    // Generate report card PDF
    $card = $service->generateReportCard($s1->id, $term->id);
    $pdfPath = app(ReportCardService::class)->getFullPath($card);
    expect(File::exists($pdfPath))->toBeTrue();
    File::delete($pdfPath);

    // Unpublish unlocks scores
    $service->unpublishResults($jss1->id, $term->id, 'Correcting CA1 entry', $admin);
    $updated = $service->enterScore($ca1->id, $s1->id, 18, $admin, 'Correction after unpublish');
    expect((float) $updated->score)->toBe(18.0);

    // Promotion requires confirm=true
    expect(fn () => $service->promoteStudents($jss1->id, $term->id, $jss2->id, false))
        ->toThrow(ValidationException::class);

    $promotion = $service->promoteStudents($jss1->id, $term->id, $jss2->id, true);
    expect($promotion['promoted'])->toContain($s1->id, $s2->id)
        ->and($promotion['repeated'])->toContain($s3->id)
        ->and($s1->fresh()->class_id)->toBe($jss2->id)
        ->and($s3->fresh()->class_id)->toBe($jss1->id);
});
