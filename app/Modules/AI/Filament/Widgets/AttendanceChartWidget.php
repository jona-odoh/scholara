<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Support\TenantContext;
use Filament\Widgets\ChartWidget;

class AttendanceChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Daily Attendance Rate (Last 30 Days, %)';

    protected function getData(): array
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        if ($schoolId <= 0) {
            return ['datasets' => [], 'labels' => []];
        }

        $trend = app(AnalyticsService::class)->getAttendanceTrend($schoolId, 30);

        return [
            'datasets' => [
                [
                    'label' => 'Attendance %',
                    'data' => $trend['values'],
                    'backgroundColor' => '#E9B44C',
                    'borderColor' => '#1A1B4B',
                ],
            ],
            'labels' => $trend['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
