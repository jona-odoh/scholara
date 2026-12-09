<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\UniversityCourse;
use App\Modules\Universal\Services\UniversityService;

it('isolates University courses strictly by school_id across tenants', function (): void {
    $uniA = School::factory()->create(['name' => 'University A', 'school_type' => 'university']);
    $uniB = School::factory()->create(['name' => 'University B', 'school_type' => 'university']);

    app(TenantContext::class)->setSchoolId($uniA->id);

    app(UniversityService::class)->createCourse([
        'school_id' => $uniA->id,
        'code' => 'CSC101',
        'title' => 'Intro to CS (Uni A)',
        'credit_units' => 3,
        'semester' => 'first',
        'level' => 100,
        'department' => 'CS',
    ]);

    app(TenantContext::class)->setSchoolId($uniB->id);
    expect(UniversityCourse::query()->count())->toBe(0);

    app(TenantContext::class)->setSchoolId($uniA->id);
    expect(UniversityCourse::query()->count())->toBe(1);
});
