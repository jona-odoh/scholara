<?php

namespace App\Modules\Finance\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Finance\Filament\Resources\InvoiceResource\Pages;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Finance\Services\ReceiptService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice Summary')
                    ->schema([
                        TextInput::make('invoice_no')->disabled(),
                        TextInput::make('status')->disabled(),
                        TextInput::make('total_kobo')
                            ->label('Total (Kobo)')
                            ->disabled(),
                        TextInput::make('discount_kobo')
                            ->label('Discount (Kobo)')
                            ->disabled(),
                        TextInput::make('paid_kobo')
                            ->label('Paid (Kobo)')
                            ->disabled(),
                        TextInput::make('balance_kobo')
                            ->label('Balance (Kobo)')
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')
                    ->label('Invoice No')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->description(fn (Invoice $record): string => (string) ($record->student?->admission_no ?? ''))
                    ->searchable(['first_name', 'last_name', 'admission_no']),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                TextColumn::make('total_kobo')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('discount_kobo')
                    ->label('Discount')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->toggleable(),
                TextColumn::make('paid_kobo')
                    ->label('Paid')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('balance_kobo')
                    ->label('Balance')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'success')
                    ->weight('bold')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        'overdue' => 'danger',
                        'cancelled' => 'gray',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partial',
                        'paid' => 'Paid',
                        'overdue' => 'Overdue',
                        'cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name'),
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->options(fn (): array => SchoolClass::query()
                        ->get()
                        ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $classId) => $q->whereHas('student', fn (Builder $sq) => $sq->where('class_id', $classId)),
                    )),
                Filter::make('overdue')
                    ->label('Overdue Only')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'overdue')),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('recordPayment')
                    ->label('Record Payment')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => $record->balance_kobo > 0 && $record->status !== 'cancelled')
                    ->form([
                        TextInput::make('amount_kobo')
                            ->label('Amount (Kobo)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(fn (Invoice $record): int => (int) $record->balance_kobo)
                            ->required(),
                        Select::make('method')
                            ->options([
                                'cash' => 'Cash',
                                'bank_transfer' => 'Bank Transfer',
                                'pos' => 'POS',
                                'ussd' => 'USSD',
                                'paystack' => 'Paystack',
                                'flutterwave' => 'Flutterwave',
                            ])
                            ->default('bank_transfer')
                            ->required(),
                        TextInput::make('reference')
                            ->label('Reference (Optional)')
                            ->maxLength(128),
                        FileUpload::make('proof_path')
                            ->label('Transfer Proof (Optional)')
                            ->directory('finance/proofs'),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        app(FeeService::class)->recordPayment(
                            invoiceId: $record->getKey(),
                            amountKobo: (int) $data['amount_kobo'],
                            method: (string) $data['method'],
                            reference: $data['reference'] ?? null,
                            proofPath: $data['proof_path'] ?? null,
                        );

                        Notification::make()
                            ->title('Payment recorded.')
                            ->success()
                            ->send();
                    }),
                Action::make('generateReceipt')
                    ->label('Receipt PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->visible(fn (Invoice $record): bool => $record->paid_kobo > 0)
                    ->action(function (Invoice $record) {
                        $payment = $record->payments()->where('status', 'verified')->latest()->first();
                        if ($payment === null) {
                            Notification::make()->title('No verified payment found.')->warning()->send();

                            return null;
                        }

                        $receipt = app(ReceiptService::class)->generate($payment);

                        return response()->download(
                            app(ReceiptService::class)->getFullPath($receipt),
                            "{$receipt->receipt_no}.pdf",
                        );
                    }),
                Action::make('markOverdue')
                    ->label('Mark Overdue')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (Invoice $record): bool => in_array($record->status, ['unpaid', 'partial'], true))
                    ->requiresConfirmation()
                    ->action(function (Invoice $record): void {
                        app(FeeService::class)->markInvoiceOverdue($record);

                        Notification::make()
                            ->title('Invoice marked as overdue.')
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }
}
