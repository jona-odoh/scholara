<?php

namespace App\Modules\Hostel\Filament\Resources;

use App\Modules\Hostel\Filament\Resources\HostelRoomResource\Pages;
use App\Modules\Hostel\Models\HostelRoom;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class HostelRoomResource extends Resource
{
    protected static ?string $model = HostelRoom::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedKey;

    protected static string | UnitEnum | null $navigationGroup = 'Hostel';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Room Details')
                    ->schema([
                        Select::make('hostel_id')
                            ->relationship('hostel', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('room_no')
                            ->required()
                            ->maxLength(32)
                            ->placeholder('e.g. A101'),
                        TextInput::make('capacity')
                            ->numeric()
                            ->minValue(1)
                            ->default(4)
                            ->required(),
                        Select::make('status')
                            ->options([
                                'available' => 'Available',
                                'full' => 'Full',
                                'maintenance' => 'Maintenance',
                            ])
                            ->default('available')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hostel.name')
                    ->label('Hostel')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('room_no')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('occupants_count')
                    ->label('Occupants')
                    ->formatStateUsing(fn (HostelRoom $record): string => "{$record->occupants_count} / {$record->capacity}")
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'full' => 'warning',
                        'maintenance' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('hostel_id')
                    ->label('Hostel')
                    ->relationship('hostel', 'name'),
                SelectFilter::make('status')
                    ->options([
                        'available' => 'Available',
                        'full' => 'Full',
                        'maintenance' => 'Maintenance',
                    ]),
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
            'index' => Pages\ListHostelRooms::route('/'),
            'create' => Pages\CreateHostelRoom::route('/create'),
            'edit' => Pages\EditHostelRoom::route('/{record}/edit'),
        ];
    }
}
