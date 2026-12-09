<?php

namespace App\Modules\Admission\Policies;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSchoolAdmin($user);
    }

    public function view(User $user, Student $student): bool
    {
        if ($this->canManageStudent($user, $student)) {
            return true;
        }

        return $user->is_active
            && (int) $user->school_id === (int) $student->school_id
            && (int) $student->parent_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $this->isSchoolAdmin($user);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->canManageStudent($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->canManageStudent($user, $student);
    }

    public function withdraw(User $user, Student $student): bool
    {
        return $this->canManageStudent($user, $student);
    }

    public function transfer(User $user, Student $student): bool
    {
        return $this->canManageStudent($user, $student);
    }

    protected function isSchoolAdmin(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyRole(['super_admin', 'admin', 'school_admin']);
    }

    protected function canManageStudent(User $user, Student $student): bool
    {
        if (! $this->isSchoolAdmin($user)) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $student->school_id;
    }
}
