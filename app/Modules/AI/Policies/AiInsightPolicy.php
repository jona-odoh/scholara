<?php

namespace App\Modules\AI\Policies;

use App\Modules\AI\Models\AiInsight;
use App\Modules\Core\Models\User;

class AiInsightPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_super_admin
            || $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal', 'hod', 'teacher', 'bursar']);
    }

    public function view(User $user, AiInsight $insight): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $insight->school_id;
    }

    public function update(User $user, AiInsight $insight): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        return (int) $user->school_id === (int) $insight->school_id
            && $user->hasAnyRole(['admin', 'school_admin', 'principal', 'hod']);
    }
}
