<?php

namespace App\Modules\HR\Policies;

use App\Modules\Core\Models\User;
use App\Modules\HR\Models\Payroll;

class PayrollPolicy
{
    public function viewAny(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'bursar', 'hr']);
    }

    public function view(User $user, Payroll $payroll): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $payroll->school_id) {
            return false;
        }

        // Admin, Bursar, or HR can view any payroll in their school
        if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'bursar', 'hr'])) {
            return true;
        }

        // Teachers & other staff can ONLY view their OWN payslip
        return (int) $payroll->user_id === (int) $user->getKey();
    }

    public function approve(User $user, Payroll $payroll): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $payroll->school_id) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'bursar']);
    }

    public function markPaid(User $user, Payroll $payroll): bool
    {
        return $this->approve($user, $payroll);
    }
}
