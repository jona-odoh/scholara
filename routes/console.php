<?php

use App\Modules\AI\Jobs\AtRiskDetectionJob;
use App\Modules\AI\Jobs\DailySnapshotJob;
use App\Modules\API\Jobs\PruneApiLogsJob;
use App\Modules\Core\Models\School;
use App\Modules\Finance\Jobs\DueFeeReminderJob;
use App\Modules\SaaS\Services\BackupService;
use App\Modules\SaaS\Services\SaaSService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('backup:run {--school= : Optional single school ID to back up}', function (BackupService $backupService): int {
    $schoolOption = $this->option('school');
    $schools = $schoolOption
        ? School::query()->whereKey((int) $schoolOption)->get()
        : School::query()->where('is_active', true)->get();

    $count = 0;
    foreach ($schools as $school) {
        $path = $backupService->createDatabaseBackup((int) $school->getKey());
        $backupService->uploadToOffsiteDisk($path);
        $count++;
    }

    $this->info("Completed {$count} school database backup(s).");

    return 0;
})->purpose('Run daily per-school database backups and optional offsite upload');

Schedule::call(fn () => app(SaaSService::class)->checkSubscriptions())->dailyAt('00:30');
Schedule::command('backup:run')->dailyAt('01:00');
Schedule::job(new DailySnapshotJob)->dailyAt('02:00');
Schedule::job(new AtRiskDetectionJob)->weeklyOn(1, '06:00');
Schedule::job(new PruneApiLogsJob)->dailyAt('03:00');
Schedule::job(new DueFeeReminderJob)->dailyAt('08:00');
