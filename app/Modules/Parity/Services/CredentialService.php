<?php

namespace App\Modules\Parity\Services;

use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CredentialService
{
    public function __construct(
        protected CommunicationService $communicationService,
        protected ActivityLogService $activityLogService,
    ) {}

    /**
     * Generate a strong temporary password for a user, update account, dispatch via email, and audit log.
     *
     * @return array{user_id: int, email: string, temporary_password: string}
     */
    public function generateCredentials(int $userId, bool $dispatch = true): array
    {
        /** @var User $user */
        $user = User::query()->withoutSchoolScope()->findOrFail($userId);
        $tempPassword = 'Sch'.random_int(1000, 9999).Str::upper(Str::random(2)).'!';

        $user->update([
            'password' => Hash::make($tempPassword),
        ]);

        if ($dispatch && $user->school_id !== null) {
            $this->communicationService->sendEmail(
                user: $user,
                subject: 'Your Scholara Login Credentials',
                body: "Hello {$user->name}, your Scholara login email is {$user->email} and your temporary password is {$tempPassword}. Please change it after signing in.",
            );
        }

        $this->activityLogService->record(
            schoolId: $user->school_id !== null ? (int) $user->school_id : null,
            action: 'credentials_generated',
            module: 'Administration',
            description: "Generated fresh credentials for {$user->email}.",
            properties: ['target_user_id' => $user->id],
        );

        return [
            'user_id' => (int) $user->id,
            'email' => $user->email,
            'temporary_password' => $tempPassword,
        ];
    }
}
