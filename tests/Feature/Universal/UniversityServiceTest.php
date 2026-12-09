<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Services\UniversityService;

it('calculates weighted semester GPA and cumulative CGPA accurately and generates transcript PDF', function (): void {
    $school = School::factory()->create(['school_type' => 'university']);
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();
    $year = AcademicYear::factory()->forSchool($school)->create(['is_current' => true]);
    $student = Student::factory()->forSchool($school)->create(['created_by' => $admin->id]);

    $service = app(UniversityService::class);

    $csc101 = $service->createCourse([
        'school_id' => $school->id,
        'code' => 'CSC101',
        'title' => 'Intro to CS',
        'credit_units' => 3,
        'semester' => 'first',
        'level' => 100,
        'department' => 'CS',
    ]);
    $mth101 = $service->createCourse([
        'school_id' => $school->id,
        'code' => 'MTH101',
        'title' => 'Calculus I',
        'credit_units' => 2,
        'semester' => 'first',
        'level' => 100,
        'department' => 'Math',
    ]);
    $csc102 = $service->createCourse([
        'school_id' => $school->id,
        'code' => 'CSC102',
        'title' => 'Data Structures',
        'credit_units' => 3,
        'semester' => 'second',
        'level' => 100,
        'department' => 'CS',
    ]);

    // First semester: A (5.0 * 3 = 15) + B (4.0 * 2 = 8) => 23 / 5 = 4.60
    $service->enrollStudent($student->id, $csc101->id, 'first', $year->id, 30, 50); // 80 = A (5.0)
    $service->enrollStudent($student->id, $mth101->id, 'first', $year->id, 25, 40); // 65 = B (4.0)

    expect($service->calculateGPA($student->id, 'first', $year->id))->toBe(4.6);

    // Second semester: C (3.0 * 3 = 9) => cumulative (15 + 8 + 9) / 8 = 32 / 8 = 4.00
    $service->enrollStudent($student->id, $csc102->id, 'second', $year->id, 20, 35); // 55 = C (3.0)

    expect($service->calculateCGPA($student->id))->toBe(4.0);

    $pdfPath = $service->generateTranscript($student->id);
    expect(file_exists($pdfPath))->toBeTrue();
});
