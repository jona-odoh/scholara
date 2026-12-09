<?php

namespace App\Modules\ELearning\Filament\Resources\QuizResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Questions';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question_text')
            ->columns([
                TextColumn::make('order')->label('#')->sortable(),
                TextColumn::make('question_text')->limit(60),
                TextColumn::make('type')->badge(),
                TextColumn::make('marks'),
            ]);
    }
}
