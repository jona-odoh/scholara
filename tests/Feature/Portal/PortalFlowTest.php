<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Services\ReportCardService;
use App\Modules\Exams\Services\ResultService;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\FeeService;
use Illuminate\Support\Facades\File;

it('loads parent dashboard with accurate balance, attendance, and average, pays via mocked Paystack, and downloads published report card', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'Portal Flow Academy'],
        adminData: ['name' => 'Admin', 'email' => 'portal-flow-admin@school.test', 'password' => 'password123'],
    );
    $admin = User::query()->forSchool($school)->where('email', 'portal-flow-admin@school.test')->first();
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
    $subject = Subject::factory()->forSchool($school)->create(['name' => 'Mathematics', 'code' => 'MTH101']);

    $parent = User::factory()->forSchool($school)->create(['email' => 'flow-parent@school.test']);
    $studentUser = User::factory()->forSchool($school)->create(['email' => 'flow-student@school.test']);

    app(TenantContext::class)->runFor($school->id, function () use ($parent, $studentUser): void {
        $parent->assignRole('parent');
        $studentUser->assignRole('student');
    });

    $student = Student::factory()->forSchool($school)->create([
        'class_id' => $class->id,
        'parent_id' => $parent->id,
        'user_id' => $studentUser->id,
    ]);

    // Attendance: 4 present + 1 absent = 80%
    $attendanceService = app(AttendanceService::class);
    for ($d = 1; $d <= 4; $d++) {
        $attendanceService->markSingle($student->id, now()->subDays($d)->toDateString(), 'present');
    }
    $attendanceService->markSingle($student->id, now()->subDays(5)->toDateString(), 'absent');

    // Fees: ₦50,000 unpaid
    $feeService = app(FeeService::class);
    $feeService->createFeeStructure([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'term_id' => $term->id,
        'name' => 'Tuition',
        'amount_kobo' => 5000000,
    ]);
    $invoice = $feeService->generateInvoiceForStudent($student->id, $term->id);

    // Results: 80 (A), published + report card generated
    $resultService = app(ResultService::class);
    $ca1 = $resultService->createAssessment($term->id, $class->id, $subject->id, 'ca1', 20, $admin->id);
    $exam = $resultService->createAssessment($term->id, $class->id, $subject->id, 'exam', 60, $admin->id);
    $resultService->enterScore($ca1->id, $student->id, 20, $admin);
    $resultService->enterScore($exam->id, $student->id, 60, $admin);
    $resultService->calculateClassResults($class->id, $term->id);
    $resultService->publishResults($class->id, $term->id, $admin, generatePdfs: true);

    $reportCard = ReportCard::query()->forSchool($school)->where('student_id', $student->id)->firstOrFail();

    // Parent dashboard shows accurate balance (₦50,000.00), attendance (80%), and average (80%)
    $this->actingAs($parent)
        ->get(route('portal.dashboard'))
        ->assertSuccessful()
        ->assertSee('₦50,000.00')
        ->assertSee('80%');

    // Parent can access all portal pages
    $this->actingAs($parent)->get(route('portal.children'))->assertSuccessful();
    $this->actingAs($parent)->get(route('portal.attendance'))->assertSuccessful();
    $this->actingAs($parent)->get(route('portal.fees'))->assertSuccessful();
    $this->actingAs($parent)->get(route('portal.results'))->assertSuccessful()->assertSee('Mathematics');
    $this->actingAs($parent)->get(route('portal.announcements'))->assertSuccessful();
    $this->actingAs($parent)->get(route('portal.messages'))->assertSuccessful();
    $this->actingAs($parent)->get(route('portal.profile'))->assertSuccessful();

    // Student can access dashboard, timetable, and fees (view-only: "Contact Parent")
    $this->actingAs($studentUser)->get(route('portal.dashboard'))->assertSuccessful();
    $this->actingAs($studentUser)->get(route('portal.timetable'))->assertSuccessful();
    $this->actingAs($studentUser)->get(route('portal.fees'))->assertSuccessful()->assertSee('Contact Parent');

    // Pay Now initializes mocked Paystack payment and marks invoice paid in testing
    $this->actingAs($parent)
        ->post(route('portal.fees.pay'), ['invoice_id' => $invoice->id])
        ->assertRedirect(route('portal.fees'));

    expect(Payment::query()->forSchool($school)->where('invoice_id', $invoice->id)->count())->toBe(1)
        ->and($invoice->fresh()->status)->toBe('paid');

    // Report Card PDF download succeeds for published report card
    $this->actingAs($parent)
        ->get(route('portal.report-card.download', $reportCard->id))
        ->assertSuccessful();

    File::delete(app(ReportCardService::class)->getFullPath($reportCard));
});
