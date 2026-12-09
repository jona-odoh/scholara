<?php

namespace App\Modules\HR\Filament\Resources;

use App\Modules\HR\Filament\Resources\JobApplicationResource\Pages;
use App\Modules\HR\Models\JobApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    protected static string | UnitEnum | null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('jobPosting.title')->label('Job')->searchable()->sortable(),
                TextColumn::make('full_name')->label('Applicant')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'shortlisted', 'interviewed' => 'info',
                        'offered' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'shortlisted' => 'Shortlisted',
                        'interviewed' => 'Interviewed',
                        'offered' => 'Offered',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                Action::make('shortlist')
                    ->label('Shortlist')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('info')
                    ->visible(fn (JobApplication $record): bool => $record->status === 'pending')
                    ->action(function (JobApplication $record): void {
                        $record->update(['status' => 'shortlisted']);
                        Notification::make()->title('Applicant shortlisted.')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->hidden(fn (JobApplication $record): bool => $record->status === 'rejected')
                    ->requiresConfirmation()
                    ->action(function (JobApplication $record): void {
                        $record->update(['status' => 'rejected']);
                        Notification::make()->title('Application rejected.')->danger()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobApplications::route('/'),
        ];
    }
}
