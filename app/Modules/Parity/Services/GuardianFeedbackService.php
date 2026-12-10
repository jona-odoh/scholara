<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Parity\Models\GuardianFeedback;
use Illuminate\Support\Facades\Auth;

class GuardianFeedbackService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data): GuardianFeedback
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return GuardianFeedback::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'guardian_id' => (int) ($data['guardian_id'] ?? Auth::id()),
            'subject' => trim((string) $data['subject']),
            'message' => trim((string) $data['message']),
            'status' => 'open',
        ]);
    }

    public function reply(int $feedbackId, string $replyText, ?int $repliedBy = null): GuardianFeedback
    {
        /** @var GuardianFeedback $feedback */
        $feedback = GuardianFeedback::query()->withoutSchoolScope()->findOrFail($feedbackId);
        $feedback->update([
            'admin_reply' => trim($replyText),
            'replied_by' => $repliedBy ?? Auth::id(),
            'replied_at' => now(),
            'status' => 'replied',
        ]);

        return $feedback->refresh();
    }
}
