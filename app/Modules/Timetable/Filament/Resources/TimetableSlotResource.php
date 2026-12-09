<?php

namespace App\Modules\Timetable\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Timetable\Filament\Resources\TimetableSlotResource\Pages;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TimetableSlotResource extends Resource
{
    protected static ?string $model = TimetableSlot::class;

    protected static ?string $slug = 'timetable-slots';

    protected static ?string $navigationLabel = 'Timetable Slots';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string | UnitEnum | null $navigationGroup = 'Timetable';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Timetable Slot')
                    ->schema([
                        Select::make('class_id')
                            ->label('Class')
                            ->relationship('schoolClass', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('subject_id')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('teacher_id')
                            ->relationship('teacher', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('day_of_week')
                            ->options([
                                'mon' => 'Monday',
                                'tue' => 'Tuesday',
                                'wed' => 'Wednesday',
                                'thu' => 'Thursday',
                                'fri' => 'Friday',
                                'sat' => 'Saturday',
                            ])
                            ->required(),
                        TimePicker::make('start_time')
                            ->seconds(false)
                            ->required(),
                        TimePicker::make('end_time')
                            ->seconds(false)
                            ->required(),
                        TextInput::make('room')
                            ->maxLength(64)
                            ->placeholder('e.g. Room 101'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('schoolClass.display_name')
                    ->label('Class')
                    ->sortable(['class_id']),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('teacher.name')
                    ->label('Teacher')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('day_of_week')
                    ->label('Day')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Time')
                    ->formatStateUsing(fn (TimetableSlot $record): string => substr((string) $record->start_time, 0, 5).' - '.substr((string) $record->end_time, 0, 5))
                    ->sortable(),
                TextColumn::make('room')
                    ->placeholder('—')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name'),
                SelectFilter::make('teacher_id')
                    ->label('Teacher')
                    ->relationship('teacher', 'name'),
                SelectFilter::make('day_of_week')
                    ->label('Day')
                    ->options([
                        'mon' => 'Monday',
                        'tue' => 'Tuesday',
                        'wed' => 'Wednesday',
                        'thu' => 'Thursday',
                        'fri' => 'Friday',
                        'sat' => 'Saturday',
                    ]),
            ])
            ->headerActions([
                Action::make('autoGenerate')
                    ->label('Auto-Generate Timetable')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('warning')
                    ->schema([
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()->get()->pluck('display_name', 'id')->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, TimetableService $service): void {
                        $count = $service->autoGenerateTimetable((int) $data['class_id']);

                        Notification::make()
                            ->title("Generated {$count} clash-free timetable slot(s).")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTimetableSlots::route('/'),
            'create' => Pages\CreateTimetableSlot::route('/create'),
            'edit' => Pages\EditTimetableSlot::route('/{record}/edit'),
        ];
    }
}
