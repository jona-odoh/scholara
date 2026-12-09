<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Support\TenantContext;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Monthly Revenue (Last 6 Months, ₦)';

    protected function getData(): array
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        if ($schoolId <= 0) {
            return ['datasets' => [], 'labels' => []];
        }

        $trend = app(AnalyticsService::class)->getRevenueTrend($schoolId, 6);

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (₦)',
                    'data' => $trend['values'],
                    'borderColor' => '#1A1B4B',
                    'backgroundColor' => 'rgba(26, 27, 75, 0.15)',
                    'fill' => true,
                ],
            ],
            'labels' => $trend['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
