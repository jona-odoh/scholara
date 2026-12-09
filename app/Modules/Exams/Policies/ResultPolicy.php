<?php

namespace App\Modules\Exams\Policies;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Result;

class ResultPolicy
{
    public function view(User $user, Result $result): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $result->school_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'hod'])) {
            return true;
        }

        $result->loadMissing('student');
        $student = $result->student;

        // Student or Parent can ONLY view published results for themselves / their child
        if ($student !== null && ((int) $student->user_id === (int) $user->getKey() || (int) $student->parent_id === (int) $user->getKey())) {
            return (bool) $result->is_published;
        }

        // Assigned subject teacher can view results for their class+subject
        return ClassSubject::query()
            ->forSchool($result->school_id)
            ->where('class_id', $result->class_id)
            ->where('subject_id', $result->subject_id)
            ->where('teacher_id', $user->getKey())
            ->exists();
    }

    public function publish(User $user, int $schoolId): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== $schoolId) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'principal', 'admin', 'school_admin']);
    }

    public function unpublish(User $user, int $schoolId): bool
    {
        return $this->publish($user, $schoolId);
    }
}
