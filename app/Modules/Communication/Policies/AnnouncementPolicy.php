<?php

namespace App\Modules\Communication\Policies;

use App\Modules\Communication\Models\Announcement;
use App\Modules\Core\Models\User;

class AnnouncementPolicy
{
    public function create(User $user): bool
    {
        return $this->isSchoolAdmin($user);
    }

    public function publish(User $user, Announcement $announcement): bool
    {
        if (! $this->isSchoolAdmin($user)) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $announcement->school_id;
    }

    protected function isSchoolAdmin(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal']);
    }
}
