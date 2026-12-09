<?php

namespace App\Modules\ELearning\Policies;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\ELearning\Models\Lesson;

class LessonPolicy
{
    public function view(User $user, Lesson $lesson): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $lesson->school_id) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'teacher'])) {
            return true;
        }

        if (! $lesson->is_published) {
            return false;
        }

        // Student can view published lessons in their own class
        $student = Student::query()
            ->forSchool($lesson->school_id)
            ->where('user_id', $user->getKey())
            ->first();

        if ($student !== null) {
            return (int) $student->class_id === (int) $lesson->class_id;
        }

        // Parent can view published lessons for any of their children's classes
        return Student::query()
            ->forSchool($lesson->school_id)
            ->where('parent_id', $user->getKey())
            ->where('class_id', $lesson->class_id)
            ->exists();
    }
}
