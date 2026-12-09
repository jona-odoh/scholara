<?php

namespace App\Modules\HR\Filament\Resources\StaffProfileResource\RelationManagers;

use App\Modules\Finance\Services\FeeService;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Services\PayslipService;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayrollsRelationManager extends RelationManager
{
    protected static string $relationship = 'payrolls';

    protected static ?string $title = 'Payslips';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('month')
            ->columns([
                TextColumn::make('month')->sortable(),
                TextColumn::make('gross_kobo')->label('Gross')->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('net_kobo')->label('Net')->weight('bold')->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('downloadPayslip')
                    ->label('Payslip PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->visible(fn (Payroll $record): bool => $record->status === 'paid')
                    ->action(function (Payroll $record) {
                        $path = app(PayslipService::class)->getFullPath($record);

                        return response()->download($path, basename($path));
                    }),
            ]);
    }
}
