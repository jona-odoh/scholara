<?php

namespace App\Modules\Hostel\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Hostel\Filament\Resources\HostelAllocationResource\Pages;
use App\Modules\Hostel\Models\HostelAllocation;
use App\Modules\Hostel\Models\HostelRoom;
use App\Modules\Hostel\Services\HostelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class HostelAllocationResource extends Resource
{
    protected static ?string $model = HostelAllocation::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string | UnitEnum | null $navigationGroup = 'Hostel';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Room Allocation')
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()
                                ->where('status', 'active')
                                ->orderBy('first_name')
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->gender} • {$s->admission_no})"])
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('hostel_room_id')
                            ->label('Room')
                            ->options(fn (): array => HostelRoom::query()
                                ->with('hostel')
                                ->orderBy('room_no')
                                ->get()
                                ->mapWithKeys(fn (HostelRoom $r): array => [$r->id => $r->display_label])
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('term_id')
                            ->relationship('term', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('bed_no')
                            ->label('Bed Number')
                            ->placeholder('e.g. Bed 1')
                            ->maxLength(32),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->searchable(['first_name', 'last_name'])
                    ->weight('bold'),
                TextColumn::make('room.hostel.name')
                    ->label('Hostel')
                    ->sortable(),
                TextColumn::make('room.room_no')
                    ->label('Room')
                    ->sortable(),
                TextColumn::make('bed_no')
                    ->placeholder('—'),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                TextColumn::make('allocated_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'vacated' => 'Vacated',
                    ]),
            ])
            ->recordActions([
                Action::make('vacate')
                    ->label('Vacate')
                    ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
                    ->color('warning')
                    ->visible(fn (HostelAllocation $record): bool => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(function (HostelAllocation $record, HostelService $service): void {
                        $service->vacateRoom((int) $record->getKey());

                        Notification::make()
                            ->title('Student vacated from room.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHostelAllocations::route('/'),
            'create' => Pages\CreateHostelAllocation::route('/create'),
        ];
    }
}
