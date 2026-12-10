<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Services\ResultService;
use App\Modules\Parity\Models\GradingScale;

class GradingScaleService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function defineBoundary(array $data): GradingScale
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return GradingScale::query()->forSchool($schoolId)->updateOrCreate(
            ['school_id' => $schoolId, 'grade' => strtoupper(trim((string) $data['grade']))],
            [
                'min_score' => (float) $data['min_score'],
                'max_score' => (float) $data['max_score'],
                'grade_point' => (float) ($data['grade_point'] ?? 0),
                'remark' => $data['remark'] ?? null,
            ],
        );
    }

    /**
     * Resolve grade using school's custom grading_scales if configured, else fallback to standard A-F.
     *
     * @return array{grade: string, grade_point: float, remark: string}
     */
    public function resolveGrade(int $schoolId, float $score): array
    {
        $match = GradingScale::query()
            ->forSchool($schoolId)
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->first();

        if ($match !== null) {
            return [
                'grade' => $match->grade,
                'grade_point' => (float) $match->grade_point,
                'remark' => (string) ($match->remark ?? ''),
            ];
        }

        $grade = ResultService::grade($score);

        return [
            'grade' => $grade,
            'grade_point' => match ($grade) {
                'A' => 5.0, 'B' => 4.0, 'C' => 3.0, 'D' => 2.0, 'E' => 1.0, default => 0.0,
            },
            'remark' => ResultService::remarkForGrade($grade),
        ];
    }
}
