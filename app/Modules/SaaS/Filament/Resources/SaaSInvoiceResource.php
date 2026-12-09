<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Finance\Services\FeeService;
use App\Modules\SaaS\Filament\Resources\SaaSInvoiceResource\Pages;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Services\SaaSService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SaaSInvoiceResource extends Resource
{
    protected static ?string $model = SaaSInvoice::class;

    protected static ?string $navigationLabel = 'SaaS Invoices';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string | UnitEnum | null $navigationGroup = 'SaaS Platform';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')->searchable()->weight('bold'),
                TextColumn::make('school.name')->label('School')->searchable(),
                TextColumn::make('amount_kobo')->label('Amount')->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'paid' ? 'success' : 'warning'),
                TextColumn::make('due_date')->date(),
            ])
            ->recordActions([
                Action::make('verifyBankPayment')
                    ->label('Verify Payment')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (SaaSInvoice $record): bool => $record->status !== 'paid')
                    ->requiresConfirmation()
                    ->action(function (SaaSInvoice $record, SaaSService $service): void {
                        $service->verifyBankPayment((int) $record->getKey(), null, auth()->user());
                        Notification::make()->title('Payment verified and subscription extended.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSaaSInvoices::route('/'),
        ];
    }
}
