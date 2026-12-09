<?php

namespace App\Modules\Academics\Policies;

use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Core\Models\User;

class LessonPlanPolicy
{
    public function approve(User $user, LessonPlan $lessonPlan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $lessonPlan->school_id) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'hod']);
    }
}
