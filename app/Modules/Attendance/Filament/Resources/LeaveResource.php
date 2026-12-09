<?php

namespace App\Modules\Attendance\Filament\Resources;

use App\Modules\Attendance\Filament\Resources\LeaveResource\Pages;
use App\Modules\Attendance\Models\Leave;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class LeaveResource extends Resource
{
    protected static ?string $model = Leave::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected static string | UnitEnum | null $navigationGroup = 'Attendance';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leave Request')
                    ->schema([
                        Select::make('user_id')
                            ->label('Staff Member')
                            ->relationship('staff', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('type')
                            ->options([
                                'sick' => 'Sick Leave',
                                'annual' => 'Annual Leave',
                                'casual' => 'Casual Leave',
                                'maternity' => 'Maternity Leave',
                                'emergency' => 'Emergency Leave',
                            ])
                            ->required(),
                        DatePicker::make('start_date')
                            ->required(),
                        DatePicker::make('end_date')
                            ->required()
                            ->afterOrEqual('start_date'),
                        Textarea::make('reason')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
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
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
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
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('type')
                    ->options([
                        'sick' => 'Sick',
                        'annual' => 'Annual',
                        'casual' => 'Casual',
                        'maternity' => 'Maternity',
                        'emergency' => 'Emergency',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Leave $record): bool => $record->status === 'pending'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('approve', $record))
                    ->requiresConfirmation()
                    ->action(function (Leave $record): void {
                        /** @var User $approver */
                        $approver = Auth::user();
                        app(AttendanceService::class)->approveLeave($record, $approver);

                        Notification::make()
                            ->title('Leave request approved.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Leave $record): bool => $record->status === 'pending'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('reject', $record))
                    ->requiresConfirmation()
                    ->action(function (Leave $record): void {
                        /** @var User $approver */
                        $approver = Auth::user();
                        app(AttendanceService::class)->rejectLeave($record, $approver);

                        Notification::make()
                            ->title('Leave request rejected.')
                            ->danger()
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
            'index' => Pages\ListLeaves::route('/'),
            'create' => Pages\CreateLeave::route('/create'),
            'edit' => Pages\EditLeave::route('/{record}/edit'),
        ];
    }
}
