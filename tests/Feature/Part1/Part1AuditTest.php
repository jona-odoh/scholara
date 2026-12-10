<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Database\Seeders\RolesSeeder;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Library\Services\LibraryCardService;
use App\Modules\Parity\Services\CredentialService;
use App\Modules\Parity\Services\GradingScaleService;
use App\Modules\Parity\Services\PromotionService;
use App\Modules\SaaS\Services\SaaSExportService;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('verifies all 18 Part 1 domains have Models, Services, Filament Resources/Pages, and Routes', function (): void {
    $domainMatrix = [
        '1. SaaS' => [
            'model' => \App\Modules\SaaS\Models\SaaSPlan::class,
            'service' => [\App\Modules\SaaS\Services\SaaSExportService::class, 'exportSchoolData'],
            'resource' => \App\Modules\SaaS\Filament\Resources\SaaSPlanResource::class,
            'route' => '/register-school',
        ],
        '2. Academic' => [
            'model' => \App\Modules\Parity\Models\Syllabus::class,
            'service' => [\App\Modules\Parity\Services\PromotionService::class, 'promoteClass'],
            'resource' => \App\Modules\Parity\Filament\Resources\SectionResource::class,
            'route' => '/admin/sections',
        ],
        '3. Student & Guardian' => [
            'model' => \App\Modules\Parity\Models\GuardianFeedback::class,
            'service' => [\App\Modules\Parity\Services\GuardianFeedbackService::class, 'submit'],
            'resource' => \App\Modules\Parity\Filament\Resources\GuardianFeedbackResource::class,
            'route' => '/admin/students',
        ],
        '4. Attendance' => [
            'model' => \App\Modules\Attendance\Models\Attendance::class,
            'service' => [\App\Modules\Attendance\Services\AttendanceService::class, 'getAttendancePercentage'],
            'resource' => \App\Modules\Attendance\Filament\Resources\AttendanceResource::class,
            'route' => '/admin/attendances',
        ],
        '5. Exams' => [
            'model' => \App\Modules\Parity\Models\GradingScale::class,
            'service' => [\App\Modules\Parity\Services\ResultPublishService::class, 'publishResults'],
            'resource' => \App\Modules\Exams\Filament\Resources\ResultResource::class,
            'route' => '/admin/broadsheets',
        ],
        '6. Accounting' => [
            'model' => \App\Modules\Finance\Models\Invoice::class,
            'service' => [\App\Modules\Finance\Services\FeeService::class, 'generateInvoicesForClass'],
            'resource' => \App\Modules\Finance\Filament\Resources\InvoiceResource::class,
            'route' => '/admin/invoices',
        ],
        '7. HRM & Payroll' => [
            'model' => \App\Modules\HR\Models\Payroll::class,
            'service' => [\App\Modules\HR\Services\HRService::class, 'generatePayrollForMonth'],
            'resource' => \App\Modules\HR\Filament\Resources\PayrollResource::class,
            'route' => '/admin/payrolls',
        ],
        '8. Leave' => [
            'model' => \App\Modules\Attendance\Models\Leave::class,
            'service' => [\App\Modules\Attendance\Services\AttendanceService::class, 'approveLeave'],
            'resource' => \App\Modules\Attendance\Filament\Resources\LeaveResource::class,
            'route' => '/admin/leaves',
        ],
        '9. Library' => [
            'model' => \App\Modules\Library\Models\Book::class,
            'service' => [\App\Modules\Library\Services\LibraryCardService::class, 'generateLibraryCard'],
            'resource' => \App\Modules\Library\Filament\Resources\BookResource::class,
            'route' => '/admin/books',
        ],
        '10. Card & Certificate' => [
            'model' => \App\Modules\SaaS\Models\IdCard::class,
            'service' => [\App\Modules\SaaS\Services\CertificateService::class, 'generateCertificate'],
            'resource' => \App\Modules\SaaS\Filament\Resources\IdCardResource::class,
            'route' => '/admin/id-cards',
        ],
        '11. Hostel' => [
            'model' => \App\Modules\Hostel\Models\Hostel::class,
            'service' => [\App\Modules\Hostel\Services\HostelService::class, 'getAvailableBeds'],
            'resource' => \App\Modules\Hostel\Filament\Resources\HostelResource::class,
            'route' => '/admin/hostels',
        ],
        '12. Transport' => [
            'model' => \App\Modules\Transport\Models\BusRoute::class,
            'service' => [\App\Modules\Transport\Services\TransportService::class, 'assignPassenger'],
            'resource' => \App\Modules\Transport\Filament\Resources\BusRouteResource::class,
            'route' => '/admin/bus-routes',
        ],
        '13. Front Office' => [
            'model' => \App\Modules\SaaS\Models\Visitor::class,
            'service' => [\App\Modules\SaaS\Services\FrontOfficeService::class, 'checkOutVisitor'],
            'resource' => \App\Modules\SaaS\Filament\Resources\VisitorResource::class,
            'route' => '/admin/visitors',
        ],
        '14. Assignment' => [
            'model' => \App\Modules\ELearning\Models\Assignment::class,
            'service' => [\App\Modules\ELearning\Services\ELearningService::class, 'gradeSubmission'],
            'resource' => \App\Modules\ELearning\Filament\Resources\AssignmentResource::class,
            'route' => '/admin/assignments',
        ],
        '15. Communication' => [
            'model' => \App\Modules\Parity\Models\SchoolEvent::class,
            'service' => [\App\Modules\Communication\Services\CommunicationService::class, 'sendBulkWithMergeTags'],
            'resource' => \App\Modules\Parity\Filament\Resources\EventResource::class,
            'route' => '/admin/events',
        ],
        '16. Public Website CMS' => [
            'model' => \App\Modules\Parity\Models\Gallery::class,
            'service' => [\App\Modules\SaaS\Services\OnboardingService::class, 'registerSchool'],
            'resource' => \App\Modules\Parity\Filament\Resources\GalleryResource::class,
            'route' => '/admin/galleries',
        ],
        '17. Reports' => [
            'model' => \App\Modules\AI\Models\AnalyticsSnapshot::class,
            'service' => [\App\Modules\Parity\Services\ReportsService::class, 'generate'],
            'resource' => \App\Modules\Parity\Filament\Pages\ReportsHubPage::class,
            'route' => '/admin/reports',
        ],
        '18. RBAC & Security' => [
            'model' => \App\Modules\Parity\Models\ActivityLog::class,
            'service' => [\App\Modules\Parity\Services\CredentialService::class, 'generateCredentials'],
            'resource' => \App\Modules\Parity\Filament\Resources\ActivityLogResource::class,
            'route' => '/admin/activity-logs',
        ],
    ];

    $registeredUris = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($r): string => '/'.ltrim($r->uri(), '/'))
        ->unique()
        ->all();

    expect($domainMatrix)->toHaveCount(18);

    foreach ($domainMatrix as $domain => $spec) {
        expect(class_exists($spec['model']))->toBeTrue("Missing model for {$domain}")
            ->and(method_exists($spec['service'][0], $spec['service'][1]))->toBeTrue("Missing service method for {$domain}")
            ->and(class_exists($spec['resource']))->toBeTrue("Missing Filament class for {$domain}")
            ->and(in_array($spec['route'], $registeredUris, true))->toBeTrue("Missing route {$spec['route']} for {$domain}");
    }
});

it('executes Part 1 gap services: tenant export ZIP, bulk promotion, grading scale, library card, credentials, and 9 roles', function (): void {
    $school = School::factory()->create(['slug' => 'part1-test-'.uniqid()]);
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();

    $year1 = AcademicYear::factory()->forSchool($school)->create(['name' => '2025/2026']);
    $year2 = AcademicYear::factory()->forSchool($school)->create(['name' => '2026/2027', 'is_current' => true]);

    $jss1 = SchoolClass::query()->forSchool($school->id)->create(['school_id' => $school->id, 'name' => 'JSS1', 'arm' => 'A', 'capacity' => 30, 'status' => 'active']);
    $jss2 = SchoolClass::query()->forSchool($school->id)->create(['school_id' => $school->id, 'name' => 'JSS2', 'arm' => 'A', 'capacity' => 30, 'status' => 'active']);
    $student = Student::factory()->forSchool($school)->create(['class_id' => $jss1->id, 'created_by' => $admin->id, 'status' => 'active']);

    // 1. Tenant CSV ZIP Export
    $zipPath = app(SaaSExportService::class)->exportSchoolData($school->id);
    expect(File::exists($zipPath))->toBeTrue();

    // 2. Bulk Class Promotion
    $promotedCount = app(PromotionService::class)->promoteClass($jss1->id, $year1->id, $year2->id, $jss2->id, $admin->id);
    expect($promotedCount)->toBe(1)
        ->and($student->refresh()->class_id)->toBe($jss2->id);

    // 3. Custom Grading Scale
    $grading = app(GradingScaleService::class);
    $grading->defineBoundary(['school_id' => $school->id, 'grade' => 'A+', 'min_score' => 90, 'max_score' => 100, 'grade_point' => 5.0, 'remark' => 'Distinction']);
    expect($grading->resolveGrade($school->id, 95)['grade'])->toBe('A+');

    // 4. Library Card PDF
    $libCardPath = app(LibraryCardService::class)->generateLibraryCard($student->id);
    expect(File::exists($libCardPath))->toBeTrue();

    // 5. Credential Generator
    $creds = app(CredentialService::class)->generateCredentials($admin->id, dispatch: false);
    expect($creds['temporary_password'])->toBeString()->not->toBeEmpty();

    // 6. RolesSeeder seeds all 9 roles + 64 granular permissions
    (new RolesSeeder)->run();
    expect(Permission::query()->count())->toBeGreaterThanOrEqual(64);
    foreach (RolesSeeder::NINE_ROLES as $roleName) {
        expect(Role::query()->where('name', $roleName)->exists())->toBeTrue();
    }

    File::deleteDirectory(app(SchoolStorageService::class)->getSchoolBasePath($school->id));
});
