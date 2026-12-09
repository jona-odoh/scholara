<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\AI\Services\AnalyticsService;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Services\FeeService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ScholaraStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        if ($schoolId <= 0) {
            return [];
        }

        $stats = app(AnalyticsService::class)->getDashboardStats($schoolId);

        return [
            Stat::make('Total Students', number_format($stats['total_students']))
                ->description("{$stats['total_teachers']} teacher(s)")
                ->color('primary'),
            Stat::make('Revenue This Term', FeeService::formatKobo($stats['revenue_this_term_kobo']))
                ->description('Verified payments')
                ->color('success'),
            Stat::make('Outstanding Fees', FeeService::formatKobo($stats['outstanding_fees_kobo']))
                ->description('Unpaid & partial invoices')
                ->color($stats['outstanding_fees_kobo'] > 0 ? 'warning' : 'success'),
            Stat::make('Attendance Today', $stats['attendance_today'].'%')
                ->description('Avg Score: '.$stats['avg_score'].'%')
                ->color($stats['attendance_today'] >= 80 ? 'success' : 'warning'),
            Stat::make('At-Risk Students', (string) $stats['at_risk_count'])
                ->description('High/Critical AI alerts')
                ->color($stats['at_risk_count'] > 0 ? 'danger' : 'success'),
        ];
    }
}
