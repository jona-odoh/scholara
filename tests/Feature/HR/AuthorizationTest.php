<?php

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Services\HRService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

it('restricts payslip viewing to own payslip for teachers and restricts approval to Admin/Bursar', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'HR Auth Academy']);
    $hr = app(HRService::class);

    $teacherA = User::factory()->forSchool($school)->create();
    $teacherB = User::factory()->forSchool($school)->create();
    $bursar = User::factory()->forSchool($school)->create();

    $hr->createStaffProfile($teacherA->id, ['school_id' => $school->id, 'position' => 'Teacher', 'basic_salary_kobo' => 10000000]);
    $hr->createStaffProfile($teacherB->id, ['school_id' => $school->id, 'position' => 'Teacher', 'basic_salary_kobo' => 10000000]);
    $hr->createStaffProfile($bursar->id, ['school_id' => $school->id, 'position' => 'Bursar', 'basic_salary_kobo' => 20000000]);

    $hr->generatePayrollForMonth('2026-02', $school->id);

    $payrollA = Payroll::query()->forSchool($school)->where('user_id', $teacherA->id)->firstOrFail();
    $payrollB = Payroll::query()->forSchool($school)->where('user_id', $teacherB->id)->firstOrFail();

    app(TenantContext::class)->runFor($school->id, function () use ($teacherA, $bursar, $payrollA, $payrollB): void {
        // Teacher A CAN view own payslip, CANNOT view Teacher B's payslip
        expect(Gate::forUser($teacherA)->allows('view', $payrollA))->toBeTrue()
            ->and(Gate::forUser($teacherA)->allows('view', $payrollB))->toBeFalse()
            ->and(Gate::forUser($bursar)->allows('view', $payrollB))->toBeTrue();
    });

    // Teacher CANNOT approve payroll
    expect(fn () => $hr->approvePayroll($payrollA->id, $teacherA))
        ->toThrow(AuthorizationException::class);

    // Bursar CAN approve payroll
    $approved = $hr->approvePayroll($payrollA->id, $bursar);
    expect($approved->status)->toBe('approved');
});
