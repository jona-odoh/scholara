<?php

namespace App\Modules\HR\Filament\Resources\PayrollResource\Pages;

use App\Modules\Core\Support\TenantContext;
use App\Modules\HR\Filament\Resources\PayrollResource;
use App\Modules\HR\Services\HRService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListPayrolls extends ListRecords
{
    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generatePayrollForMonth')
                ->label('Generate Payroll For Month')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('primary')
                ->form([
                    TextInput::make('month')
                        ->label('Month (YYYY-MM)')
                        ->default(date('Y-m'))
                        ->regex('/^\d{4}-\d{2}$/')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $schoolId = app(TenantContext::class)->getSchoolId() ?? (int) Auth::user()?->school_id;
                    $count = app(HRService::class)->generatePayrollForMonth((string) $data['month'], (int) $schoolId);

                    Notification::make()
                        ->title("Generated {$count} draft payroll record(s) for {$data['month']}.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
