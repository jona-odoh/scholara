<?php

namespace App\Modules\Library\Filament\Resources;

use App\Modules\Finance\Services\FeeService;
use App\Modules\Library\Filament\Resources\BookLoanResource\Pages;
use App\Modules\Library\Models\BookLoan;
use App\Modules\Library\Services\LibraryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BookLoanResource extends Resource
{
    protected static ?string $model = BookLoan::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBookmarkSquare;

    protected static string | UnitEnum | null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->searchable(['first_name', 'last_name'])
                    ->placeholder('—'),
                TextColumn::make('book.title')
                    ->label('Book')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'borrowed' => 'info',
                        'returned' => 'success',
                        'overdue' => 'danger',
                        'lost' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('fine_kobo')
                    ->label('Fine')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('fine_paid')
                    ->label('Fine Paid')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Paid' : 'Unpaid')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'borrowed' => 'Borrowed',
                        'returned' => 'Returned',
                        'overdue' => 'Overdue',
                        'lost' => 'Lost',
                    ]),
            ])
            ->recordActions([
                Action::make('return')
                    ->label('Return')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('success')
                    ->visible(fn (BookLoan $record): bool => in_array($record->status, ['borrowed', 'overdue'], true))
                    ->requiresConfirmation()
                    ->action(function (BookLoan $record, LibraryService $service): void {
                        $updated = $service->returnBook((int) $record->getKey());

                        $fineNote = $updated->fine_kobo > 0
                            ? ' Fine: '.FeeService::formatKobo($updated->fine_kobo)
                            : '';

                        Notification::make()
                            ->title('Book returned.'.$fineNote)
                            ->success()
                            ->send();
                    }),
                Action::make('markLost')
                    ->label('Mark Lost')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (BookLoan $record): bool => in_array($record->status, ['borrowed', 'overdue'], true))
                    ->requiresConfirmation()
                    ->action(function (BookLoan $record, LibraryService $service): void {
                        $service->markLost((int) $record->getKey());

                        Notification::make()
                            ->title('Book marked as lost.')
                            ->warning()
                            ->send();
                    }),
                Action::make('payFine')
                    ->label('Mark Fine Paid')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('warning')
                    ->visible(fn (BookLoan $record): bool => $record->fine_kobo > 0 && ! $record->fine_paid)
                    ->requiresConfirmation()
                    ->action(function (BookLoan $record, LibraryService $service): void {
                        $service->payFine((int) $record->getKey());

                        Notification::make()
                            ->title('Fine marked as paid.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookLoans::route('/'),
        ];
    }
}
