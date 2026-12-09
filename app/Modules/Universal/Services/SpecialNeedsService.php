<?php

namespace App\Modules\Universal\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\IepGoal;
use App\Modules\Universal\Models\IepPlan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SpecialNeedsService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createIEP(array $data): IepPlan
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail((int) $data['student_id']);
        $schoolId = (int) ($data['school_id'] ?? $student->school_id);

        return IepPlan::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'student_id' => $student->getKey(),
            'disability_type' => trim((string) $data['disability_type']),
            'support_needs' => trim((string) $data['support_needs']),
            'therapist_name' => $data['therapist_name'] ?? null,
            'accommodations' => $data['accommodations'] ?? [],
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'end_date' => $data['end_date'] ?? now()->addMonths(6)->toDateString(),
            'status' => $data['status'] ?? 'active',
            'created_by' => $data['created_by'] ?? Auth::id(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addGoal(int $iepPlanId, array $data): IepGoal
    {
        /** @var IepPlan $plan */
        $plan = IepPlan::query()->withoutSchoolScope()->findOrFail($iepPlanId);

        $current = max(0, min(100, (int) ($data['current_percentage'] ?? 0)));
        $target = max(1, min(100, (int) ($data['target_percentage'] ?? 100)));
        $status = $current >= 100 ? 'achieved' : ($current > 0 ? 'in_progress' : 'not_started');

        return IepGoal::query()->forSchool((int) $plan->school_id)->create([
            'school_id' => $plan->school_id,
            'iep_plan_id' => $plan->getKey(),
            'goal_title' => trim((string) $data['goal_title']),
            'target_percentage' => $target,
            'current_percentage' => $current,
            'status' => $status,
            'reviewed_at' => $current > 0 ? now() : null,
        ]);
    }

    /**
     * Update IEP Goal progress (strictly 0-100). Automatically marks 'achieved' at 100%.
     *
     * @throws ValidationException
     */
    public function updateGoalProgress(int $goalId, int $newPercentage, ?User $reviewer = null): IepGoal
    {
        if ($newPercentage < 0 || $newPercentage > 100) {
            throw ValidationException::withMessages([
                'current_percentage' => ['Goal progress percentage must be between 0 and 100.'],
            ]);
        }

        /** @var IepGoal $goal */
        $goal = IepGoal::query()->withoutSchoolScope()->findOrFail($goalId);
        $oldPercentage = (int) $goal->current_percentage;

        $status = $newPercentage >= 100
            ? 'achieved'
            : ($newPercentage > 0 ? 'in_progress' : 'not_started');

        $goal->update([
            'current_percentage' => $newPercentage,
            'status' => $status,
            'reviewed_at' => now(),
        ]);

        Log::info('IEP Goal progress updated', [
            'school_id' => $goal->school_id,
            'iep_goal_id' => $goal->getKey(),
            'old_percentage' => $oldPercentage,
            'new_percentage' => $newPercentage,
            'reviewer_id' => $reviewer?->getKey() ?? Auth::id(),
        ]);

        return $goal->refresh();
    }

    /**
     * Return overall IEP goal progress percentage for a student (NO comparative ranking).
     *
     * @return array{overall_percentage: float, total_goals: int, achieved_goals: int, goals: \Illuminate\Support\Collection}
     */
    public function getIEPProgress(int $studentId): array
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        $plans = IepPlan::query()
            ->forSchool((int) $student->school_id)
            ->with('goals')
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->get();

        $goals = $plans->flatMap(fn (IepPlan $p) => $p->goals);
        $total = $goals->count();
        $achieved = $goals->where('status', 'achieved')->count();
        $overall = $total > 0 ? round((float) $goals->avg('current_percentage'), 2) : 0.0;

        return [
            'overall_percentage' => $overall,
            'total_goals' => $total,
            'achieved_goals' => $achieved,
            'goals' => $goals->values(),
        ];
    }
}
