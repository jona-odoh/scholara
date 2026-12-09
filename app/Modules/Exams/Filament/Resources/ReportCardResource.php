<?php

namespace App\Modules\Exams\Filament\Resources;

use App\Modules\Core\Models\User;
use App\Modules\Exams\Filament\Resources\ReportCardResource\Pages;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Services\ReportCardService;
use App\Modules\Exams\Services\ResultService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ReportCardResource extends Resource
{
    protected static ?string $model = ReportCard::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?int $navigationSort = 4;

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
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                TextColumn::make('average')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('position')
                    ->formatStateUsing(fn (ReportCard $record): string => $record->position ? "{$record->position} / {$record->total_students}" : '—')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('generatePdf')
                    ->label('Generate PDF')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('info')
                    ->action(function (ReportCard $record): void {
                        app(ReportCardService::class)->generatePDF($record);

                        Notification::make()->title('Report card PDF generated.')->success()->send();
                    }),
                Action::make('downloadPdf')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('primary')
                    ->action(function (ReportCard $record) {
                        $path = app(ReportCardService::class)->getFullPath($record);

                        return response()->download($path, basename($path));
                    }),
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->hidden(fn (ReportCard $record): bool => $record->is_published)
                    ->requiresConfirmation()
                    ->action(function (ReportCard $record): void {
                        /** @var User $publisher */
                        $publisher = Auth::user();
                        app(ResultService::class)->publishResults((int) $record->class_id, (int) $record->term_id, $publisher, false);

                        Notification::make()->title('Results and report cards published.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReportCards::route('/'),
        ];
    }
}
