<?php

namespace App\Modules\Transport\Filament\Resources;

use App\Modules\Transport\Filament\Resources\BusRouteResource\Pages;
use App\Modules\Transport\Models\BusRoute;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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

class BusRouteResource extends Resource
{
    protected static ?string $model = BusRoute::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string | UnitEnum | null $navigationGroup = 'Transport';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Route Information')
                    ->schema([
                        TextInput::make('route_name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Lekki Route'),
                        Select::make('driver_id')
                            ->label('Driver')
                            ->relationship('driver', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('vehicle_plate')
                            ->maxLength(32)
                            ->placeholder('e.g. KJA-123AB'),
                        TextInput::make('capacity')
                            ->numeric()
                            ->minValue(1)
                            ->default(30)
                            ->required(),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Pickup Points & Fees (in Kobo)')
                    ->schema([
                        Repeater::make('pickup_points')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Stop Name')
                                    ->required(),
                                TextInput::make('time')
                                    ->label('Pickup Time')
                                    ->placeholder('07:00')
                                    ->required(),
                                TextInput::make('fee_kobo')
                                    ->label('Term Fee (Kobo)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Integer kobo (e.g. 2500000 = ₦25,000.00)')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->minItems(1)
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('route_name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('vehicle_plate')
                    ->placeholder('—'),
                TextColumn::make('driver.name')
                    ->label('Driver')
                    ->placeholder('Unassigned'),
                TextColumn::make('capacity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('subscriptions_count')
                    ->counts('subscriptions')
                    ->label('Riders'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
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
            'index' => Pages\ListBusRoutes::route('/'),
            'create' => Pages\CreateBusRoute::route('/create'),
            'edit' => Pages\EditBusRoute::route('/{record}/edit'),
        ];
    }
}
