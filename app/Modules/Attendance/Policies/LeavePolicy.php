<?php

namespace App\Modules\Attendance\Policies;

use App\Modules\Attendance\Models\Leave;
use App\Modules\Core\Models\User;

class LeavePolicy
{
    public function approve(User $user, Leave $leave): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $leave->school_id) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'hod']);
    }

    public function reject(User $user, Leave $leave): bool
    {
        return $this->approve($user, $leave);
    }
}
