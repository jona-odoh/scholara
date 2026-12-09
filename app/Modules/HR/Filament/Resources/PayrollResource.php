<?php

namespace App\Modules\HR\Filament\Resources;

use App\Modules\Core\Models\User;
use App\Modules\Finance\Services\FeeService;
use App\Modules\HR\Filament\Resources\PayrollResource\Pages;
use App\Modules\HR\Models\Payroll;
use App\Modules\HR\Services\HRService;
use App\Modules\HR\Services\PayslipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class PayrollResource extends Resource
{
    protected static ?string $model = Payroll::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string | UnitEnum | null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('month')->searchable()->sortable(),
                TextColumn::make('staff.name')->label('Staff')->searchable()->sortable(),
                TextColumn::make('basic_salary_kobo')
                    ->label('Basic')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('allowances_kobo')
                    ->label('Allowances')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('deductions_kobo')
                    ->label('Deductions')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('net_kobo')
                    ->label('Net Pay')
                    ->weight('bold')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'approved' => 'info',
                        'draft' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->options(fn (): array => Payroll::query()->distinct()->pluck('month', 'month')->all()),
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'approved' => 'Approved',
                        'paid' => 'Paid',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('info')
                    ->visible(fn (Payroll $record): bool => $record->status === 'draft'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('approve', $record))
                    ->requiresConfirmation()
                    ->action(function (Payroll $record): void {
                        /** @var User $approver */
                        $approver = Auth::user();
                        app(HRService::class)->approvePayroll($record->getKey(), $approver);

                        Notification::make()->title('Payroll approved.')->success()->send();
                    }),
                Action::make('markPaid')
                    ->label('Mark Paid')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Payroll $record): bool => $record->status === 'approved'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('markPaid', $record))
                    ->requiresConfirmation()
                    ->action(function (Payroll $record): void {
                        /** @var User $payer */
                        $payer = Auth::user();
                        app(HRService::class)->markPayrollPaid($record->getKey(), $payer);

                        Notification::make()->title('Payroll marked paid and payslip generated.')->success()->send();
                    }),
                Action::make('downloadPayslip')
                    ->label('Payslip')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('primary')
                    ->visible(fn (Payroll $record): bool => $record->status === 'paid')
                    ->action(function (Payroll $record) {
                        $path = app(PayslipService::class)->getFullPath($record);

                        return response()->download($path, basename($path));
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label('Approve Selected')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            /** @var User $approver */
                            $approver = Auth::user();
                            $service = app(HRService::class);
                            $count = 0;
                            foreach ($records as $record) {
                                /** @var Payroll $record */
                                if ($record->status === 'draft') {
                                    $service->approvePayroll($record->getKey(), $approver);
                                    $count++;
                                }
                            }
                            Notification::make()->title("Approved {$count} payroll record(s).")->success()->send();
                        }),
                    BulkAction::make('markSelectedPaid')
                        ->label('Mark Selected Paid')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            /** @var User $payer */
                            $payer = Auth::user();
                            $service = app(HRService::class);
                            $count = 0;
                            foreach ($records as $record) {
                                /** @var Payroll $record */
                                if ($record->status === 'approved') {
                                    $service->markPayrollPaid($record->getKey(), $payer);
                                    $count++;
                                }
                            }
                            Notification::make()->title("Marked {$count} payroll record(s) as paid.")->success()->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayrolls::route('/'),
        ];
    }
}
