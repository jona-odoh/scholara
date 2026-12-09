<?php

namespace App\Modules\Exams\Policies;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Assessment;

class AssessmentPolicy
{
    public function enterScore(User $user, Assessment $assessment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $assessment->school_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal'])) {
            return true;
        }

        return ClassSubject::query()
            ->forSchool($assessment->school_id)
            ->where('class_id', $assessment->class_id)
            ->where('subject_id', $assessment->subject_id)
            ->where('teacher_id', $user->getKey())
            ->exists();
    }
}
