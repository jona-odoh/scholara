<?php

namespace App\Modules\AI\Jobs;

use App\Modules\Academics\Models\Term;
use App\Modules\AI\Services\AIService;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AtRiskDetectionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(AIService $aiService): void
    {
        School::query()
            ->where('is_active', true)
            ->chunkById(50, function ($schools) use ($aiService): void {
                foreach ($schools as $school) {
                    $schoolId = (int) $school->getKey();
                    $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');
                    if ($termId === null) {
                        continue;
                    }

                    $insights = $aiService->detectAtRiskStudents($schoolId, (int) $termId);
                    if ($insights->isEmpty()) {
                        continue;
                    }

                    $principals = User::query()
                        ->forSchool($schoolId)
                        ->whereHas('roles', fn ($q) => $q->whereIn('name', ['principal', 'admin', 'school_admin']))
                        ->get();

                    foreach ($principals as $recipient) {
                        AppNotification::query()->forSchool($schoolId)->create([
                            'school_id' => $schoolId,
                            'user_id' => $recipient->getKey(),
                            'type' => 'announcement',
                            'title' => "Weekly AI Alert: {$insights->count()} at-risk student(s) detected",
                            'body' => 'Review the new AI Suggestions in AI & Analytics -> AI Insights before taking action.',
                            'data' => ['count' => $insights->count(), 'term_id' => $termId],
                            'is_read' => false,
                        ]);
                    }
                }
            });
    }
}
