<?php

namespace App\Modules\Parity\Services;

use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Parity\Models\TwoFactorCode;

class TwoFactorService
{
    public function __construct(
        protected CommunicationService $communicationService,
    ) {}

    public function generateCode(User $user): TwoFactorCode
    {
        // Invalidate any prior unused codes
        TwoFactorCode::query()
            ->where('user_id', $user->getKey())
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = TwoFactorCode::query()->create([
            'user_id' => $user->getKey(),
            'code' => $code,
            'expires_at' => now()->addMinutes(10),
        ]);

        if ($user->school_id !== null) {
            $this->communicationService->sendEmail(
                user: $user,
                subject: 'Your Scholara 2FA Verification Code',
                body: "Your 6-digit Scholara login verification code is {$code}. It expires in 10 minutes.",
            );
        }

        return $record;
    }

    public function verifyCode(User $user, string $code): bool
    {
        $record = TwoFactorCode::query()
            ->where('user_id', $user->getKey())
            ->where('code', trim($code))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($record === null) {
            return false;
        }

        $record->update(['used_at' => now()]);

        return true;
    }

    public function toggle(User $user, bool $enabled): User
    {
        $user->update(['two_factor_enabled' => $enabled]);

        return $user->refresh();
    }
}
