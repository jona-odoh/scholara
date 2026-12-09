<?php

namespace App\Modules\API\Jobs;

use App\Modules\API\Models\ApiLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PruneApiLogsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        ApiLog::query()
            ->withoutSchoolScope()
            ->where('created_at', '<', now()->subDays(30))
            ->delete();
    }
}
