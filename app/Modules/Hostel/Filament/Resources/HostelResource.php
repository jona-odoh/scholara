<?php

namespace App\Modules\Hostel\Filament\Resources;

use App\Modules\Hostel\Filament\Resources\HostelResource\Pages;
use App\Modules\Hostel\Models\Hostel;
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

class HostelResource extends Resource
{
    protected static ?string $model = Hostel::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string | UnitEnum | null $navigationGroup = 'Hostel';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hostel Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Boys Hostel A'),
                        Select::make('gender')
                            ->options([
                                'male' => 'Male (Boys)',
                                'female' => 'Female (Girls)',
                            ])
                            ->required(),
                        TextInput::make('capacity')
                            ->numeric()
                            ->minValue(1)
                            ->default(50)
                            ->required(),
                        Select::make('warden_id')
                            ->label('Warden')
                            ->relationship('warden', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('gender')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('capacity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rooms_count')
                    ->counts('rooms')
                    ->label('Rooms'),
                TextColumn::make('warden.name')
                    ->label('Warden')
                    ->placeholder('Unassigned'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('gender')
                    ->options([
                        'male' => 'Male',
                        'female' => 'Female',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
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
            'index' => Pages\ListHostels::route('/'),
            'create' => Pages\CreateHostel::route('/create'),
            'edit' => Pages\EditHostel::route('/{record}/edit'),
        ];
    }
}
