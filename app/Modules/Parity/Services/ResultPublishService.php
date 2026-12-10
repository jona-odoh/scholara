<?php

namespace App\Modules\Parity\Services;

use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Services\ResultService;

class ResultPublishService
{
    public function __construct(
        protected ResultService $resultService,
        protected CommunicationService $communicationService,
    ) {}

    /**
     * Publish class results for a term and broadcast parent SMS/email notices via CommunicationService.
     *
     * @return array{published_count: int, notified_parents: int}
     */
    public function publishResults(int $classId, int $termId, User $publisher): array
    {
        $publishedCount = $this->resultService->publishResults($classId, $termId, $publisher);
        $notified = $this->communicationService->sendResultPublished($classId, $termId, $publisher);

        return [
            'published_count' => $publishedCount,
            'notified_parents' => $notified,
        ];
    }
}
