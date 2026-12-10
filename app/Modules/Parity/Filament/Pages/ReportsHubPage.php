<?php

namespace App\Modules\Parity\Filament\Pages;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Parity\Services\ReportsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ReportsHubPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string | UnitEnum | null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'All Reports (20)';

    protected static ?string $title = 'Scholara Reports Center';

    protected static ?string $slug = 'reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'parity::filament.reports-hub';

    public string $reportKey = 'income';

    public string $fromDate = '';

    public string $toDate = '';

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function exportCsv(ReportsService $service)
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        $report = $service->generate($this->reportKey, $schoolId, [
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
        ]);

        $csv = $service->toCsv($report['columns'], $report['rows']);

        return response()->streamDownload(fn () => print($csv), "scholara-{$this->reportKey}-report.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $schoolId = (int) (app(TenantContext::class)->getSchoolId() ?? auth()->user()?->school_id ?? 0);
        $report = $schoolId > 0
            ? app(ReportsService::class)->generate($this->reportKey, $schoolId, [
                'from_date' => $this->fromDate,
                'to_date' => $this->toDate,
            ])
            : ['title' => 'Select School', 'columns' => [], 'rows' => [], 'summary' => []];

        return [
            'catalog' => ReportsService::CATALOG,
            'report' => $report,
        ];
    }
}
