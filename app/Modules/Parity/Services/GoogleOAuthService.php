<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleOAuthService
{
    /**
     * Link an existing user by email/google_id or create a new user account from Google OAuth profile.
     * Does not interfere with standard password login.
     */
    public function findOrCreateUser(string $googleId, string $email, string $name, ?int $schoolId = null): User
    {
        $normalizedEmail = strtolower(trim($email));

        $user = User::query()
            ->withoutSchoolScope()
            ->where('google_id', $googleId)
            ->orWhere('email', $normalizedEmail)
            ->first();

        if ($user !== null) {
            if ($user->google_id === null) {
                $user->update(['google_id' => $googleId]);
            }

            return $user->refresh();
        }

        $resolvedSchoolId = $schoolId ?? School::query()->value('id');

        return User::query()->withoutSchoolScope()->create([
            'school_id' => $resolvedSchoolId,
            'name' => trim($name) ?: 'Google User',
            'email' => $normalizedEmail,
            'google_id' => $googleId,
            'password' => Hash::make(Str::random(24)),
            'is_active' => true,
        ]);
    }
}
