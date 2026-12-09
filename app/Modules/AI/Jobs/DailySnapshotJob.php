<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Services\AIService;
use App\Modules\Core\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DailySnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(AIService $aiService): void
    {
        School::query()
            ->where('is_active', true)
            ->chunkById(50, function ($schools) use ($aiService): void {
                foreach ($schools as $school) {
                    $aiService->generateDailySnapshot((int) $school->getKey());
                }
            });
    }
}
