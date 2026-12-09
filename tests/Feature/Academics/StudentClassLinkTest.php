<?php

use App\Modules\Academics\Database\Seeders\AcademicsSeeder;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Database\Seeders\AdmissionSeeder;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Models\School;

it('preserves all 20 seeded demo students and links them to SchoolClass records via class_id FK', function (): void {
    $this->seed([
        CoreSeeder::class,
        AcademicsSeeder::class,
        AdmissionSeeder::class,
    ]);

    $school = School::query()->where('code', 'SCH001')->firstOrFail();

    $students = Student::query()->forSchool($school)->get();
    expect($students)->toHaveCount(20);

    $targetClass = SchoolClass::query()
        ->forSchool($school)
        ->where('name', 'JSS1')
        ->where('arm', 'A')
        ->firstOrFail();

    $student = $students->first();
    $student->update(['class_id' => $targetClass->id]);

    expect($student->fresh()->class_id)->toBe($targetClass->id)
        ->and($student->fresh()->schoolClass->id)->toBe($targetClass->id)
        ->and($targetClass->students()->pluck('id'))->toContain($student->id);
});
