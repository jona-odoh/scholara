<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BranchService;
use App\Modules\Core\Support\TenantContext;
use Spatie\Permission\Models\Role;

it('prevents Branch A data from leaking to Branch B via Mobile API and Eloquent scope', function (): void {
    $owner = User::factory()->create(['is_super_admin' => true]);
    $branchService = app(BranchService::class);
    $group = $branchService->createSchoolGroup($owner->id, 'Multi Branch Group', 'premium', 5, 2000);

    $branchA = $branchService->createBranch($group->id, ['name' => 'Branch A', 'branch_code' => 'BRA-01']);
    $branchB = $branchService->createBranch($group->id, ['name' => 'Branch B', 'branch_code' => 'BRB-02']);

    Role::findOrCreate('parent', 'web');

    $parentA = User::factory()->forSchool($branchA)->create();
    app(TenantContext::class)->runFor($branchA->id, fn () => $parentA->assignRole('parent'));

    $parentB = User::factory()->forSchool($branchB)->create();
    app(TenantContext::class)->runFor($branchB->id, fn () => $parentB->assignRole('parent'));

    $studentA = Student::factory()->forSchool($branchA)->create([
        'parent_id' => $parentA->id,
        'created_by' => $owner->id,
    ]);
    $studentB = Student::factory()->forSchool($branchB)->create([
        'parent_id' => $parentB->id,
        'created_by' => $owner->id,
    ]);

    // Branch B parent token cannot see Branch A student via API
    $tokenB = $parentB->createToken('branch-b', ['parent'])->plainTextToken;

    $listRes = $this->withToken($tokenB)->getJson('/api/v1/children')->assertOk();
    $returnedIds = collect($listRes->json('data'))->pluck('id')->all();

    expect($returnedIds)->toContain($studentB->id)
        ->and($returnedIds)->not->toContain($studentA->id);

    $this->withToken($tokenB)->getJson("/api/v1/children/{$studentA->id}/attendance")->assertForbidden();

    // Eloquent tenant scope isolation between branches
    app(TenantContext::class)->setSchoolId($branchB->id);
    expect(Student::query()->pluck('id')->all())->toBe([$studentB->id]);
});
