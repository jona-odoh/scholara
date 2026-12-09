<?php

namespace App\Modules\Finance\Policies;

use App\Modules\Core\Models\User;
use App\Modules\Finance\Models\Payment;

class PaymentPolicy
{
    public function verify(User $user, Payment $payment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $user->school_id !== (int) $payment->school_id) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'bursar']);
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $this->verify($user, $payment);
    }
}
