<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;

it('isolates attendance records strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);
    $academicsService = app(AcademicsService::class);
    $attendanceService = app(AttendanceService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'East Campus'],
        adminData: ['name' => 'Admin East', 'email' => 'admin@east.test', 'password' => 'password123'],
    );
    $schoolB = $schoolService->create(
        data: ['name' => 'West Campus'],
        adminData: ['name' => 'Admin West', 'email' => 'admin@west.test', 'password' => 'password123'],
    );

    foreach ([$schoolA, $schoolB] as $school) {
        $year = AcademicYear::factory()->forSchool($school)->create();
        $academicsService->createTerm([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonths(2)->toDateString(),
            'is_current' => true,
        ]);
    }

    $classA = SchoolClass::factory()->forSchool($schoolA)->create();
    $classB = SchoolClass::factory()->forSchool($schoolB)->create();

    $studentA = Student::factory()->forSchool($schoolA)->create(['class_id' => $classA->id, 'first_name' => 'EastOnlyStudent']);
    $studentB = Student::factory()->forSchool($schoolB)->create(['class_id' => $classB->id, 'first_name' => 'WestOnlyStudent']);

    $attendanceA = $attendanceService->markSingle($studentA->id, now()->toDateString(), 'present');
    $attendanceB = $attendanceService->markSingle($studentB->id, now()->toDateString(), 'present');

    $adminB = User::query()->forSchool($schoolB)->where('email', 'admin@west.test')->first();

    app(TenantContext::class)->runFor($schoolB->id, function () use ($attendanceA, $attendanceB): void {
        expect(Attendance::query()->pluck('id')->all())->toBe([$attendanceB->id])
            ->and(Attendance::query()->find($attendanceA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/attendances')
        ->assertSuccessful()
        ->assertSee('WestOnlyStudent')
        ->assertDontSee('EastOnlyStudent');

    $this->actingAs($adminB)->get('/admin/staff-attendances')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/leaves')->assertSuccessful();
});
