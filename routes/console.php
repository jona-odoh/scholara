<?php

use App\Modules\AI\Jobs\AtRiskDetectionJob;
use App\Modules\AI\Jobs\DailySnapshotJob;
use App\Modules\API\Jobs\PruneApiLogsJob;
use App\Modules\Finance\Jobs\DueFeeReminderJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new DailySnapshotJob)->dailyAt('02:00');
Schedule::job(new AtRiskDetectionJob)->weeklyOn(1, '06:00');
Schedule::job(new PruneApiLogsJob)->dailyAt('03:00');
Schedule::job(new DueFeeReminderJob)->dailyAt('08:00');
