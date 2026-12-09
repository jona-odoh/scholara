<?php

namespace App\Modules\Universal\Policies;

use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Universal\Models\IepPlan;

class IepPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'teacher', 'parent']);
    }

    /**
     * Strict IEP Privacy: Only Admin + Assigned Class Teacher + Parent of that specific child can view.
     */
    public function view(User $user, IepPlan $plan): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $plan->school_id) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'school_admin', 'principal'])) {
            return true;
        }

        /** @var Student|null $student */
        $student = Student::query()->forSchool((int) $plan->school_id)->with('schoolClass')->find($plan->student_id);
        if ($student === null) {
            return false;
        }

        if ($user->hasRole('teacher')) {
            return (int) $student->schoolClass?->class_teacher_id === (int) $user->getKey()
                || (int) $plan->created_by === (int) $user->getKey();
        }

        if ($user->hasRole('parent')) {
            if ((int) $student->parent_id === (int) $user->getKey()) {
                return true;
            }

            return ParentChild::query()
                ->forSchool((int) $plan->school_id)
                ->where('parent_id', $user->getKey())
                ->where('student_id', $student->getKey())
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'teacher']);
    }

    public function update(User $user, IepPlan $plan): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $plan->school_id
            && $user->hasAnyRole(['admin', 'school_admin', 'principal', 'teacher']);
    }
}
