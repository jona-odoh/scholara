<?php

namespace App\Modules\Attendance\Filament\Resources;

use App\Modules\Attendance\Filament\Resources\StaffAttendanceResource\Pages;
use App\Modules\Attendance\Models\StaffAttendance;
use App\Modules\Attendance\Services\AttendanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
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

class StaffAttendanceResource extends Resource
{
    protected static ?string $model = StaffAttendance::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string | UnitEnum | null $navigationGroup = 'Attendance';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Staff Attendance')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('user_id')
                            ->label('Staff Member')
                            ->relationship('staff', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        DatePicker::make('date')
                            ->default(now())
                            ->maxDate(now())
                            ->required(),
                        Select::make('status')
                            ->options([
                                'present' => 'Present',
                                'absent' => 'Absent',
                                'late' => 'Late',
                                'on_leave' => 'On Leave',
                            ])
                            ->default('present')
                            ->required(),
                        TimePicker::make('check_in')
                            ->seconds(false),
                        TimePicker::make('check_out')
                            ->seconds(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('staff.name')
                    ->label('Staff')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date')
                    ->date()
                    ->sortable(),
                TextColumn::make('check_in')
                    ->label('Check-In')
                    ->placeholder('—'),
                TextColumn::make('check_out')
                    ->label('Check-Out')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success',
                        'absent' => 'danger',
                        'late' => 'warning',
                        'on_leave' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'late' => 'Late',
                        'on_leave' => 'On Leave',
                    ]),
            ])
            ->recordActions([
                Action::make('checkIn')
                    ->label('Check-In')
                    ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                    ->color('success')
                    ->hidden(fn (StaffAttendance $record): bool => $record->check_in !== null)
                    ->action(function (StaffAttendance $record): void {
                        app(AttendanceService::class)->checkInStaff($record);

                        Notification::make()
                            ->title('Staff checked in.')
                            ->success()
                            ->send();
                    }),
                Action::make('checkOut')
                    ->label('Check-Out')
                    ->icon(Heroicon::OutlinedArrowLeftStartOnRectangle)
                    ->color('warning')
                    ->visible(fn (StaffAttendance $record): bool => $record->check_in !== null && $record->check_out === null)
                    ->action(function (StaffAttendance $record): void {
                        app(AttendanceService::class)->checkOutStaff($record);

                        Notification::make()
                            ->title('Staff checked out.')
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListStaffAttendances::route('/'),
            'create' => Pages\CreateStaffAttendance::route('/create'),
            'edit' => Pages\EditStaffAttendance::route('/{record}/edit'),
        ];
    }
}
