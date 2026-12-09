<?php

namespace App\Modules\Communication\Jobs;

use App\Modules\Communication\Services\CommunicationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BulkSmsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  list<array{phone: string, user_id: ?int}>  $recipients
     */
    public function __construct(
        public readonly int $schoolId,
        public readonly array $recipients,
        public readonly string $message,
        public readonly ?int $sentBy = null,
    ) {}

    public function handle(CommunicationService $communicationService): void
    {
        foreach ($this->recipients as $recipient) {
            if (empty($recipient['phone'])) {
                continue;
            }

            try {
                $communicationService->sendSms(
                    phone: (string) $recipient['phone'],
                    message: $this->message,
                    schoolId: $this->schoolId,
                    userId: $recipient['user_id'] ?? null,
                    sentBy: $this->sentBy,
                );
            } catch (\Throwable) {
                // Invalid individual phone numbers shouldn't halt the rest of the batch.
            }
        }
    }
}
