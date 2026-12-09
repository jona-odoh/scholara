<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Services\ResultService;
use App\Modules\Finance\Services\FeeService;

it('strictly blocks parents from viewing other parents children, students from paying fees or viewing other students, and unpublished results', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Portal Security Academy'],
        adminData: ['name' => 'Admin', 'email' => 'portal-sec-admin@school.test', 'password' => 'password123'],
    );
    $admin = User::query()->forSchool($school)->where('email', 'portal-sec-admin@school.test')->first();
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
    $subject = Subject::factory()->forSchool($school)->create(['name' => 'Chemistry', 'code' => 'CHM101']);

    $parentA = User::factory()->forSchool($school)->create();
    $parentB = User::factory()->forSchool($school)->create();
    $studentUserA = User::factory()->forSchool($school)->create();

    app(TenantContext::class)->runFor($school->id, function () use ($parentA, $parentB, $studentUserA): void {
        $parentA->assignRole('parent');
        $parentB->assignRole('parent');
        $studentUserA->assignRole('student');
    });

    $childA = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'parent_id' => $parentA->id,
        'user_id' => $studentUserA->id,
    ]);
    $childB = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'parent_id' => $parentB->id,
    ]);

    $feeService = app(FeeService::class);
    $feeService->createFeeStructure([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
    ]);
    $invoiceA = $feeService->generateInvoiceForStudent($childA->id, $term->id);
    $invoiceB = $feeService->generateInvoiceForStudent($childB->id, $term->id);

    $resultService = app(ResultService::class);
    $exam = $resultService->createAssessment($term->id, $class->id, $subject->id, 'exam', 60, $admin->id);
    $resultService->enterScore($exam->id, $childA->id, 55, $admin);
    $resultService->calculateClassResults($class->id, $term->id);

    $unpublishedCardA = ReportCard::query()->forSchool($school)->create([
        'school_id' => $school->id,
        'student_id' => $childA->id,
        'term_id' => $term->id,
        'class_id' => $class->id,
        'average' => 55,
        'position' => 1,
        'total_students' => 2,
        'attendance_percentage' => 100,
        'is_published' => false,
    ]);

    // 1. Parent A CANNOT access Parent B's child via child switcher or query param
    $this->actingAs($parentA)->get(route('portal.children.switch', $childB->id))->assertForbidden();
    $this->actingAs($parentA)->get(route('portal.fees', ['child' => $childB->id]))->assertForbidden();
    $this->actingAs($parentA)->get(route('portal.attendance', ['child' => $childB->id]))->assertForbidden();
    $this->actingAs($parentA)->get(route('portal.results', ['child' => $childB->id]))->assertForbidden();

    // 2. Parent A CANNOT pay Parent B's invoice
    $this->actingAs($parentA)->post(route('portal.fees.pay'), ['invoice_id' => $invoiceB->id])->assertForbidden();

    // 3. Student A CANNOT access Student B
    $this->actingAs($studentUserA)->get(route('portal.results', ['child' => $childB->id]))->assertForbidden();

    // 4. Student A CANNOT pay fees (403)
    $this->actingAs($studentUserA)->post(route('portal.fees.pay'), ['invoice_id' => $invoiceA->id])->assertForbidden();

    // 5. Parent A CANNOT see unpublished results or download unpublished report card
    $this->actingAs($parentA)
        ->get(route('portal.results'))
        ->assertSuccessful()
        ->assertSee('Results not yet published')
        ->assertDontSee('Chemistry');

    $this->actingAs($parentA)
        ->get(route('portal.report-card.download', $unpublishedCardA->id))
        ->assertForbidden();
});
