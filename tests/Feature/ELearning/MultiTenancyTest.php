<?php

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Services\ELearningService;

it('isolates lessons strictly by school_id across tenants', function (): void {
    $schoolService = app(SchoolService::class);
    $eLearning = app(ELearningService::class);

    $schoolA = $schoolService->create(
        data: ['name' => 'ELearn School A'],
        adminData: ['name' => 'Admin A', 'email' => 'el-a@school.test', 'password' => 'password123'],
    );
    $schoolB = $schoolService->create(
        data: ['name' => 'ELearn School B'],
        adminData: ['name' => 'Admin B', 'email' => 'el-b@school.test', 'password' => 'password123'],
    );

    $adminA = User::query()->forSchool($schoolA)->where('email', 'el-a@school.test')->first();
    $adminB = User::query()->forSchool($schoolB)->where('email', 'el-b@school.test')->first();

    $lessonA = $eLearning->createLesson([
        'school_id' => $schoolA->id,
        'class_id' => SchoolClass::factory()->forSchool($schoolA)->create()->id,
        'subject_id' => Subject::factory()->forSchool($schoolA)->create()->id,
        'teacher_id' => $adminA->id,
        'title' => 'SchoolAOnlyLesson',
        'type' => 'text',
        'is_published' => true,
    ]);

    $lessonB = $eLearning->createLesson([
        'school_id' => $schoolB->id,
        'class_id' => SchoolClass::factory()->forSchool($schoolB)->create()->id,
        'subject_id' => Subject::factory()->forSchool($schoolB)->create()->id,
        'teacher_id' => $adminB->id,
        'title' => 'SchoolBOnlyLesson',
        'type' => 'text',
        'is_published' => true,
    ]);

    app(TenantContext::class)->runFor($schoolB->id, function () use ($lessonA, $lessonB): void {
        expect(Lesson::query()->pluck('id')->all())->toBe([$lessonB->id])
            ->and(Lesson::query()->find($lessonA->id))->toBeNull();
    });

    $this->actingAs($adminB)
        ->get('/admin/lessons')
        ->assertSuccessful()
        ->assertSee('SchoolBOnlyLesson')
        ->assertDontSee('SchoolAOnlyLesson');

    $this->actingAs($adminB)->get('/admin/assignments')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/submissions')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/quizzes')->assertSuccessful();
    $this->actingAs($adminB)->get('/admin/questions')->assertSuccessful();
});
