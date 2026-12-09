<?php

namespace App\Modules\Finance\Filament\Resources;

use App\Modules\Core\Models\User;
use App\Modules\Finance\Filament\Resources\PaymentResource\Pages;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Finance\Services\ReceiptService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payment Record')
                    ->schema([
                        TextInput::make('reference')->disabled(),
                        TextInput::make('method')->disabled(),
                        TextInput::make('amount_kobo')->label('Amount (Kobo)')->disabled(),
                        TextInput::make('status')->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('invoice.invoice_no')
                    ->label('Invoice No')
                    ->searchable(),
                TextColumn::make('amount_kobo')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('method')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->upper()->toString())
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'pending' => 'warning',
                        'failed', 'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('method')
                    ->options([
                        'paystack' => 'Paystack',
                        'flutterwave' => 'Flutterwave',
                        'bank_transfer' => 'Bank Transfer',
                        'cash' => 'Cash',
                        'ussd' => 'USSD',
                        'pos' => 'POS',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'failed' => 'Failed',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('verify')
                    ->label('Verify')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Payment $record): bool => $record->status === 'pending'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('verify', $record))
                    ->requiresConfirmation()
                    ->action(function (Payment $record): void {
                        /** @var User $verifier */
                        $verifier = Auth::user();
                        app(FeeService::class)->verifyPayment($record->getKey(), $verifier);

                        Notification::make()
                            ->title('Payment verified and receipt generated.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Payment $record): bool => $record->status === 'pending'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('reject', $record))
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        /** @var User $verifier */
                        $verifier = Auth::user();
                        app(FeeService::class)->rejectPayment($record->getKey(), (string) $data['reason'], $verifier);

                        Notification::make()
                            ->title('Payment rejected.')
                            ->danger()
                            ->send();
                    }),
                Action::make('downloadReceipt')
                    ->label('Receipt')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->visible(fn (Payment $record): bool => $record->status === 'verified')
                    ->action(function (Payment $record) {
                        $receipt = app(ReceiptService::class)->generate($record);

                        return response()->download(
                            app(ReceiptService::class)->getFullPath($receipt),
                            "{$receipt->receipt_no}.pdf",
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}
