<?php

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Models\PayrollAudit;
use App\Modules\HR\Services\HRService;
use App\Modules\HR\Services\PayslipService;
use Illuminate\Support\Facades\File;

it('generates monthly payroll with exact integer kobo gross/net, skips duplicates, approves, marks paid with payslip PDF, and logs salary audit', function (): void {
    $school = app(SchoolService::class)->create(
        data: ['name' => 'HR Payroll Academy'],
        adminData: ['name' => 'HR Admin', 'email' => 'hr-admin@school.test', 'password' => 'password123'],
    );
    $admin = User::query()->forSchool($school)->where('email', 'hr-admin@school.test')->first();
    $teacher = User::factory()->forSchool($school)->create(['name' => 'John Teacher']);

    $hr = app(HRService::class);

    // Basic = ₦100,000 = 10,000,000 kobo
    $profile = $hr->createStaffProfile($teacher->id, [
        'school_id' => $school->id,
        'department' => 'Academic',
        'position' => 'Teacher',
        'basic_salary_kobo' => 10000000,
    ]);

    expect($profile->staff_no)->toMatch('/^STF-\d{4}-\d{4}$/');

    // Generate payroll for 2026-01:
    // Housing 20% = 2,000,000; Transport 10% = 1,000,000; Medical 5% = 500,000 -> Allowances = 3,500,000 (₦35k)
    // Gross = 13,500,000 (₦135k)
    // Tax 7% of gross = 945,000; Pension 8% of basic = 800,000 -> Deductions = 1,745,000
    // Net = 13,500,000 - 1,745,000 = 11,755,000
    $created = $hr->generatePayrollForMonth('2026-01', $school->id);
    expect($created)->toBe(1);

    // Duplicate NOT created
    expect($hr->generatePayrollForMonth('2026-01', $school->id))->toBe(0)
        ->and(Payroll::query()->forSchool($school)->where('month', '2026-01')->count())->toBe(1);

    $payroll = Payroll::query()->forSchool($school)->where('user_id', $teacher->id)->firstOrFail();

    expect($payroll->basic_salary_kobo)->toBe(10000000)
        ->and($payroll->allowances_kobo)->toBe(3500000)
        ->and($payroll->gross_kobo)->toBe(13500000)
        ->and($payroll->deductions_kobo)->toBe(1745000)
        ->and($payroll->net_kobo)->toBe(11755000)
        ->and($payroll->status)->toBe('draft');

    // Approve
    $approved = $hr->approvePayroll($payroll->id, $admin);
    expect($approved->status)->toBe('approved')
        ->and($approved->approved_by)->toBe($admin->id);

    // Mark paid + generates payslip PDF
    $paid = $hr->markPayrollPaid($payroll->id, $admin);
    expect($paid->status)->toBe('paid')
        ->and($paid->paid_at)->not->toBeNull()
        ->and($paid->payslip_pdf_path)->not->toBeNull();

    $pdfPath = app(PayslipService::class)->getFullPath($paid);
    expect(File::exists($pdfPath))->toBeTrue();
    File::delete($pdfPath);

    // Salary update logs immutable PayrollAudit
    $hr->updateSalary($teacher->id, 12000000, $admin, 'Annual promotion increment');
    $audit = PayrollAudit::query()->forSchool($school)->where('user_id', $teacher->id)->first();

    expect($audit)->not->toBeNull()
        ->and($audit->old_salary)->toBe(10000000)
        ->and($audit->new_salary)->toBe(12000000)
        ->and($audit->changed_by)->toBe($admin->id);
});
