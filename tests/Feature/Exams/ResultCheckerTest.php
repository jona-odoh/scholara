<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Exams\Models\ResultPin;
use App\Modules\Exams\Services\ResultService;
use Illuminate\Validation\ValidationException;

it('checks published results with a valid PIN and rejects invalid, expired, used, or unpublished results', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Checker Academy'],
        adminData: ['name' => 'Admin', 'email' => 'checker-admin@school.test', 'password' => 'password123'],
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

    $class = SchoolClass::factory()->forSchool($school)->create();
    $subject = Subject::factory()->forSchool($school)->create(['name' => 'Physics', 'code' => 'PHY101']);
    $student = Student::factory()->forSchool($school)->create(['class_id' => $class->id]);
    $admin = User::query()->forSchool($school)->where('email', 'checker-admin@school.test')->first();

    $service = app(ResultService::class);
    $exam = $service->createAssessment($term->id, $class->id, $subject->id, 'exam', 60, $admin->id);
    $service->enterScore($exam->id, $student->id, 55, $admin);
    $service->calculateClassResults($class->id, $term->id);

    $pins = $service->generatePins($term->id, 2, $school->id);
    $validPin = $pins[0];
    $expiredPin = $pins[1];
    $expiredPin->update(['expires_at' => now()->subDay()]);

    // Unpublished results rejected
    expect(fn () => $service->checkResult($validPin->pin_code, $student->admission_no))
        ->toThrow(ValidationException::class, 'No published results');

    // Publish results
    $service->publishResults($class->id, $term->id, $admin, generatePdfs: false);

    // Invalid PIN rejected
    expect(fn () => $service->checkResult('PIN-INVALID-0000', $student->admission_no))
        ->toThrow(ValidationException::class, 'Invalid result checker PIN');

    // Expired PIN rejected
    expect(fn () => $service->checkResult($expiredPin->pin_code, $student->admission_no))
        ->toThrow(ValidationException::class, 'expired');

    // Valid PIN succeeds on public route and marks PIN as used
    $this->post(route('results.check.submit'), [
        'admission_no' => $student->admission_no,
        'pin_code' => $validPin->pin_code,
    ])->assertSuccessful()
        ->assertSee($student->full_name)
        ->assertSee('Physics');

    expect(ResultPin::query()->withoutSchoolScope()->find($validPin->id)->is_used)->toBeTrue();

    // Reusing the same PIN is rejected
    expect(fn () => $service->checkResult($validPin->pin_code, $student->admission_no))
        ->toThrow(ValidationException::class, 'already been used');
});
