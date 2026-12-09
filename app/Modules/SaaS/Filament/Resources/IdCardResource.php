<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\SaaS\Filament\Resources\IdCardResource\Pages;
use App\Modules\SaaS\Models\IdCard;
use App\Modules\SaaS\Services\CardService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IdCardResource extends Resource
{
    protected static ?string $model = IdCard::class;

    protected static ?string $navigationLabel = 'ID Cards';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string | UnitEnum | null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('card_no')->searchable()->weight('bold'),
                TextColumn::make('user_type')->badge(),
                TextColumn::make('issued_at')->date(),
                TextColumn::make('expires_at')->date(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger'),
            ])
            ->headerActions([
                Action::make('generateStudentCard')
                    ->label('Generate Student ID Card')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, CardService $service): void {
                        $card = $service->generateStudentIDCard((int) $data['student_id']);
                        Notification::make()->title("ID Card {$card->card_no} generated.")->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (IdCard $record): bool => ! empty($record->pdf_path))
                    ->action(fn (IdCard $record) => response()->download(storage_path('app/'.ltrim((string) $record->pdf_path, '/')))),
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->visible(fn (IdCard $record): bool => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(function (IdCard $record): void {
                        $record->update(['status' => 'revoked']);
                        Notification::make()->title('ID Card revoked.')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIdCards::route('/'),
        ];
    }
}
