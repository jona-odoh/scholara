<?php

namespace App\Modules\Universal\Filament\Resources\IepPlanResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GoalsRelationManager extends RelationManager
{
    protected static string $relationship = 'goals';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('goal_title')->required()->maxLength(255),
                TextInput::make('target_percentage')->numeric()->minValue(1)->maxValue(100)->default(100)->required(),
                TextInput::make('current_percentage')->numeric()->minValue(0)->maxValue(100)->default(0)->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('goal_title')->weight('bold'),
                TextColumn::make('current_percentage')->label('Progress')->suffix('%'),
                TextColumn::make('target_percentage')->label('Target')->suffix('%'),
                TextColumn::make('status')->badge(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()]);
    }
}
