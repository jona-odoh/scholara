<?php

namespace App\Modules\Admission\Policies;

use App\Modules\Admission\Models\Application;
use App\Modules\Core\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSchoolAdmin($user);
    }

    public function view(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function create(User $user): bool
    {
        return $this->isSchoolAdmin($user);
    }

    public function update(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function delete(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function admit(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function inviteForTest(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function makeOffer(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    public function reject(User $user, Application $application): bool
    {
        return $this->canManageApplication($user, $application);
    }

    protected function isSchoolAdmin(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyRole(['super_admin', 'admin', 'school_admin']);
    }

    protected function canManageApplication(User $user, Application $application): bool
    {
        if (! $this->isSchoolAdmin($user)) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $application->school_id;
    }
}
