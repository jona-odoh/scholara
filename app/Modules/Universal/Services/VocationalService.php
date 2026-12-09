<?php

namespace App\Modules\Universal\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\SkillAssessment;
use App\Modules\Universal\Models\SkillModule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class VocationalService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createModule(array $data): SkillModule
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return SkillModule::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'title' => trim((string) $data['title']),
            'trade' => trim((string) $data['trade']),
            'duration_weeks' => max(1, (int) ($data['duration_weeks'] ?? 12)),
            'level' => strtolower((string) ($data['level'] ?? 'beginner')),
        ]);
    }

    /**
     * Assess a vocational trainee.
     * Rule: Competent if total >= 50 AND practical_score >= 30; otherwise Not Yet Competent.
     *
     * @throws ValidationException
     */
    public function assessSkill(
        int $skillModuleId,
        int $studentId,
        float $theoryScore,
        float $practicalScore,
        ?int $assessedBy = null,
    ): SkillAssessment {
        if ($theoryScore < 0 || $theoryScore > 40) {
            throw ValidationException::withMessages([
                'theory_score' => ['Theory score must be between 0 and 40.'],
            ]);
        }

        if ($practicalScore < 0 || $practicalScore > 60) {
            throw ValidationException::withMessages([
                'practical_score' => ['Practical score must be between 0 and 60.'],
            ]);
        }

        /** @var SkillModule $module */
        $module = SkillModule::query()->withoutSchoolScope()->findOrFail($skillModuleId);
        $schoolId = (int) $module->school_id;
        Student::query()->forSchool($schoolId)->findOrFail($studentId);

        $total = round($theoryScore + $practicalScore, 2);
        $competency = ($total >= 50.0 && $practicalScore >= 30.0)
            ? 'competent'
            : 'not_yet_competent';

        return SkillAssessment::query()->forSchool($schoolId)->updateOrCreate(
            [
                'school_id' => $schoolId,
                'skill_module_id' => $module->getKey(),
                'student_id' => $studentId,
            ],
            [
                'theory_score' => $theoryScore,
                'practical_score' => $practicalScore,
                'total' => $total,
                'competency' => $competency,
                'assessed_by' => $assessedBy ?? Auth::id(),
                'assessed_at' => now(),
            ],
        );
    }

    /**
     * Return percentage of assessed modules where the student (or school) is marked Competent.
     */
    public function getCompetencyRate(int $schoolId, ?int $studentId = null): float
    {
        $query = SkillAssessment::query()
            ->forSchool($schoolId)
            ->where('competency', '!=', 'not_assessed')
            ->when($studentId !== null, fn ($q) => $q->where('student_id', $studentId));

        $total = (clone $query)->count();
        if ($total === 0) {
            return 0.0;
        }

        $competent = (clone $query)->where('competency', 'competent')->count();

        return round(($competent / $total) * 100, 2);
    }
}
