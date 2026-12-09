<?php

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\HR\Models\JobPosting;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Services\HRService;

it('isolates payrolls strictly by school_id across tenants and serves per-school public careers page', function (): void {
    $schoolService = app(SchoolService::class);
    $hr = app(HRService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'HR School A'],
        adminData: ['name' => 'Admin A', 'email' => 'hr-a@school.test', 'password' => 'password123'],
    );
    $schoolB = $schoolService->create(
        data: ['name' => 'HR School B'],
        adminData: ['name' => 'Admin B', 'email' => 'hr-b@school.test', 'password' => 'password123'],
    );

    $staffA = User::factory()->forSchool($schoolA)->create(['name' => 'SchoolAOnlyStaff']);
    $staffB = User::factory()->forSchool($schoolB)->create(['name' => 'SchoolBOnlyStaff']);

    $hr->createStaffProfile($staffA->id, ['school_id' => $schoolA->id, 'position' => 'Teacher', 'basic_salary_kobo' => 10000000]);
    $hr->createStaffProfile($staffB->id, ['school_id' => $schoolB->id, 'position' => 'Teacher', 'basic_salary_kobo' => 10000000]);

    $hr->generatePayrollForMonth('2026-03', $schoolA->id);
    $hr->generatePayrollForMonth('2026-03', $schoolB->id);

    $payrollA = Payroll::query()->forSchool($schoolA)->firstOrFail();
    $payrollB = Payroll::query()->forSchool($schoolB)->firstOrFail();
    $adminB = User::query()->forSchool($schoolB)->where('email', 'hr-b@school.test')->first();

    app(TenantContext::class)->runFor($schoolB->id, function () use ($payrollA, $payrollB): void {
        expect(Payroll::query()->pluck('id')->all())->toBe([$payrollB->id])
            ->and(Payroll::query()->find($payrollA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/payrolls')
        ->assertSuccessful()
        ->assertSee('SchoolBOnlyStaff')
        ->assertDontSee('SchoolAOnlyStaff');

    $this->actingAs($adminB)->get('/admin/staff-profiles')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/appraisals')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/job-postings')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/job-applications')->assertSuccessful();

    // Public careers page per school slug
    JobPosting::query()->forSchool($schoolB)->create([
        'school_id' => $schoolB->id,
        'title' => 'Biology Educator',
        'department' => 'Academic',
        'description' => 'Teach Biology.',
        'requirements' => 'B.Sc Biology.',
        'deadline' => now()->addDays(15)->toDateString(),
        'status' => 'open',
    ]);

    $this->get(route('hr.careers', $schoolB->slug))
        ->assertSuccessful()
        ->assertSee('Biology Educator');
});
