<?php

namespace App\Modules\Exams\Filament\Resources;

use App\Modules\Exams\Filament\Resources\ResultPinResource\Pages;
use App\Modules\Exams\Models\ResultPin;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ResultPinResource extends Resource
{
    protected static ?string $model = ResultPin::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedKey;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pin_code')
                    ->label('PIN Code')
                    ->copyable()
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                IconColumn::make('is_used')
                    ->label('Used')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_used')->label('Used'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListResultPins::route('/'),
        ];
    }
}
