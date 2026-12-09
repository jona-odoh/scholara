<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Services\IslamicService;

it('tracks Quran memorization across the 114 surahs and computes percentage accurately', function (): void {
    $school = School::factory()->create(['school_type' => 'islamic']);
    app(TenantContext::class)->setSchoolId($school->id);
    $teacher = User::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['created_by' => $teacher->id]);

    $service = app(IslamicService::class);
    expect(IslamicService::getSurahList())->toHaveCount(114);

    // Record 3 memorized surahs and 1 memorizing
    $service->recordQuranProgress(['school_id' => $school->id, 'student_id' => $student->id, 'surah_no' => 1, 'ayah_from' => 1, 'ayah_to' => 7, 'status' => 'memorized', 'teacher_id' => $teacher->id]);
    $service->recordQuranProgress(['school_id' => $school->id, 'student_id' => $student->id, 'surah_no' => 112, 'ayah_from' => 1, 'ayah_to' => 4, 'status' => 'memorized', 'teacher_id' => $teacher->id]);
    $service->recordQuranProgress(['school_id' => $school->id, 'student_id' => $student->id, 'surah_no' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'status' => 'memorized', 'teacher_id' => $teacher->id]);
    $service->recordQuranProgress(['school_id' => $school->id, 'student_id' => $student->id, 'surah_no' => 113, 'ayah_from' => 1, 'ayah_to' => 5, 'status' => 'memorizing', 'teacher_id' => $teacher->id]);

    $progress = $service->getMemorizationProgress($student->id);
    expect($progress['memorized_surahs'])->toBe(3)
        ->and($progress['total_surahs'])->toBe(114)
        ->and($progress['percentage'])->toBe(round((3 / 114) * 100, 2));
});
