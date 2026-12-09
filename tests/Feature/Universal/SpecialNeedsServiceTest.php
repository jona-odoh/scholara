<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Services\SpecialNeedsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

it('validates IEP goal progress 0-100, marks 100% achieved, and enforces strict parent privacy', function (): void {
    $school = School::factory()->create(['school_type' => 'special_needs']);
    app(TenantContext::class)->setSchoolId($school->id);

    Role::findOrCreate('parent', 'web');
    Role::findOrCreate('admin', 'web');

    $admin = User::factory()->forSchool($school)->create();
    app(TenantContext::class)->runFor($school->id, fn () => $admin->assignRole('admin'));

    $parentA = User::factory()->forSchool($school)->create();
    app(TenantContext::class)->runFor($school->id, fn () => $parentA->assignRole('parent'));

    $parentB = User::factory()->forSchool($school)->create();
    app(TenantContext::class)->runFor($school->id, fn () => $parentB->assignRole('parent'));

    $childB = Student::factory()->forSchool($school)->create([
        'parent_id' => $parentB->id,
        'created_by' => $admin->id,
    ]);

    $service = app(SpecialNeedsService::class);
    $plan = $service->createIEP([
        'school_id' => $school->id,
        'student_id' => $childB->id,
        'disability_type' => 'Autism',
        'support_needs' => 'Sensory quiet breaks',
        'accommodations' => ['Quiet Room', 'Extra Time'],
        'created_by' => $admin->id,
    ]);
    $goal = $service->addGoal($plan->id, ['goal_title' => 'Complete 5-step visual schedule', 'target_percentage' => 100]);

    // Invalid > 100 throws
    expect(fn () => $service->updateGoalProgress($goal->id, 120, $admin))
        ->toThrow(ValidationException::class);

    // Valid 100% marks achieved
    $updated = $service->updateGoalProgress($goal->id, 100, $admin);
    expect($updated->status)->toBe('achieved')
        ->and($service->getIEPProgress($childB->id)['overall_percentage'])->toBe(100.0);

    // Privacy: Parent A CANNOT view Parent B's child IEP; Parent B & Admin CAN
    expect(Gate::forUser($parentA)->allows('view', $plan))->toBeFalse()
        ->and(Gate::forUser($parentB)->allows('view', $plan))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $plan))->toBeTrue();
});
