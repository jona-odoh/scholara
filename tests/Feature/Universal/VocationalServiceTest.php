<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Services\VocationalService;

it('marks vocational trainee competent only when total >= 50 AND practical >= 30', function (): void {
    $school = School::factory()->create(['school_type' => 'vocational']);
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['created_by' => $admin->id]);

    $service = app(VocationalService::class);
    $welding = $service->createModule(['school_id' => $school->id, 'title' => 'Welding', 'trade' => 'Metalwork']);
    $catering = $service->createModule(['school_id' => $school->id, 'title' => 'Catering', 'trade' => 'Hospitality']);

    // Competent: theory 25 + practical 35 = 60 (>=50 and practical >=30)
    $pass = $service->assessSkill($welding->id, $student->id, 25, 35, $admin->id);
    expect($pass->competency)->toBe('competent')
        ->and($pass->total)->toBe(60.0);

    // Not Yet Competent: theory 35 + practical 20 = 55 (>=50, but practical < 30!)
    $fail = $service->assessSkill($catering->id, $student->id, 35, 20, $admin->id);
    expect($fail->competency)->toBe('not_yet_competent');

    expect($service->getCompetencyRate($school->id, $student->id))->toBe(50.0);
});
