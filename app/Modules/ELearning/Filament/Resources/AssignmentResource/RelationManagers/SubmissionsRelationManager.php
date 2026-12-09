<?php

namespace App\Modules\ELearning\Filament\Resources\AssignmentResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Submissions';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('student.full_name')->label('Student'),
                TextColumn::make('status')->badge(),
                TextColumn::make('score')->placeholder('—'),
                TextColumn::make('submitted_at')->dateTime(),
            ]);
    }
}
