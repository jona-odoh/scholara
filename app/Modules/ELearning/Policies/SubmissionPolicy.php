<?php

namespace App\Modules\ELearning\Policies;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Core\Models\User;
use App\Modules\ELearning\Models\Submission;

class SubmissionPolicy
{
    public function grade(User $user, Submission $submission): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $submission->school_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal'])) {
            return true;
        }

        $submission->loadMissing('assignment');
        $assignment = $submission->assignment;

        if ($assignment === null) {
            return false;
        }

        if ((int) $assignment->teacher_id === (int) $user->getKey()) {
            return true;
        }

        return ClassSubject::query()
            ->forSchool($submission->school_id)
            ->where('class_id', $assignment->class_id)
            ->where('subject_id', $assignment->subject_id)
            ->where('teacher_id', $user->getKey())
            ->exists();
    }
}
