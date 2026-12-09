<?php

namespace App\Modules\Universal\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\MontessoriObservation;
use Illuminate\Support\Facades\Auth;

class MontessoriService
{
    public const AREAS = [
        'practical_life' => 'Practical Life',
        'sensorial' => 'Sensorial',
        'language' => 'Language',
        'mathematics' => 'Mathematics',
        'cultural' => 'Cultural',
    ];

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Record a qualitative Montessori observation (NO numeric grades).
     *
     * @param  array<string, mixed>  $data
     */
    public function recordObservation(array $data): MontessoriObservation
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail((int) $data['student_id']);
        $schoolId = (int) ($data['school_id'] ?? $student->school_id);

        return MontessoriObservation::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'student_id' => $student->getKey(),
            'area' => strtolower((string) $data['area']),
            'activity' => trim((string) $data['activity']),
            'level' => strtolower((string) ($data['level'] ?? 'introduced')),
            'observation_date' => $data['observation_date'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'guide_id' => $data['guide_id'] ?? Auth::id(),
        ]);
    }

    /**
     * Return % Mastered per Montessori area and overall mastery summary.
     *
     * @return array{
     *     overall_percentage: float,
     *     total_activities: int,
     *     mastered_activities: int,
     *     areas: array<string, array{label: string, total: int, mastered: int, percentage: float}>
     * }
     */
    public function getChildProgress(int $studentId): array
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        $observations = MontessoriObservation::query()
            ->forSchool((int) $student->school_id)
            ->where('student_id', $studentId)
            ->get();

        $areas = [];
        $totalAll = 0;
        $masteredAll = 0;

        foreach (self::AREAS as $key => $label) {
            $areaItems = $observations->where('area', $key);
            $total = $areaItems->count();
            $mastered = $areaItems->where('level', 'mastered')->count();

            $totalAll += $total;
            $masteredAll += $mastered;

            $areas[$key] = [
                'label' => $label,
                'total' => $total,
                'mastered' => $mastered,
                'percentage' => $total > 0 ? round(($mastered / $total) * 100, 2) : 0.0,
            ];
        }

        return [
            'overall_percentage' => $totalAll > 0 ? round(($masteredAll / $totalAll) * 100, 2) : 0.0,
            'total_activities' => $totalAll,
            'mastered_activities' => $masteredAll,
            'areas' => $areas,
        ];
    }
}
