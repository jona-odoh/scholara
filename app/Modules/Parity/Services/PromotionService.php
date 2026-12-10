<?php

namespace App\Modules\Parity\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Parity\Models\StudentPromotion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function __construct(
        protected ActivityLogService $activityLogService,
    ) {}

    /**
     * Bulk promote all active students from one class/year to the next in an atomic DB transaction.
     */
    public function promoteClass(
        int $classId,
        int $fromYearId,
        int $toYearId,
        int $toClassId,
        ?int $promotedBy = null,
    ): int {
        /** @var SchoolClass $fromClass */
        $fromClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $fromClass->school_id;

        SchoolClass::query()->forSchool($schoolId)->findOrFail($toClassId);
        AcademicYear::query()->forSchool($schoolId)->findOrFail($fromYearId);
        AcademicYear::query()->forSchool($schoolId)->findOrFail($toYearId);

        $actorId = $promotedBy ?? Auth::id();

        return DB::transaction(function () use ($schoolId, $classId, $fromYearId, $toYearId, $toClassId, $actorId): int {
            $students = Student::query()
                ->forSchool($schoolId)
                ->where('class_id', $classId)
                ->where('status', 'active')
                ->get();

            foreach ($students as $student) {
                $student->update([
                    'class_id' => $toClassId,
                    'section_id' => null,
                ]);

                StudentPromotion::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'student_id' => $student->getKey(),
                    'from_academic_year_id' => $fromYearId,
                    'to_academic_year_id' => $toYearId,
                    'from_class_id' => $classId,
                    'to_class_id' => $toClassId,
                    'promoted_by' => $actorId,
                ]);
            }

            $this->activityLogService->record(
                schoolId: $schoolId,
                action: 'bulk_promote',
                module: 'Academics',
                description: "Promoted {$students->count()} student(s) from class #{$classId} to class #{$toClassId}.",
                properties: ['from_class_id' => $classId, 'to_class_id' => $toClassId, 'count' => $students->count()],
                userId: $actorId,
            );

            return $students->count();
        });
    }
}
