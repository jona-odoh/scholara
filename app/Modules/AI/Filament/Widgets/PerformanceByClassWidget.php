<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Support\TenantContext;
use Filament\Widgets\ChartWidget;

class PerformanceByClassWidget extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Average Score by Class (Current Term)';

    protected function getData(): array
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        if ($schoolId <= 0) {
            return ['datasets' => [], 'labels' => []];
        }

        $perf = app(AnalyticsService::class)->getPerformanceByClass($schoolId);

        return [
            'datasets' => [
                [
                    'label' => 'Average Score',
                    'data' => $perf['values'],
                    'backgroundColor' => '#4f46e5',
                ],
            ],
            'labels' => $perf['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
