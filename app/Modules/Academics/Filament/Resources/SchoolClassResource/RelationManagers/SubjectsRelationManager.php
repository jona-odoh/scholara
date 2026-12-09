<?php

namespace App\Modules\Academics\Filament\Resources\SchoolClassResource\RelationManagers;

use App\Modules\Core\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'subjects';

    protected static ?string $title = 'Subjects';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('department')
                    ->badge(),
                IconColumn::make('is_core')
                    ->label('Core')
                    ->boolean(),
                TextColumn::make('pivot.teacher_id')
                    ->label('Teacher')
                    ->formatStateUsing(fn (?int $state): string => $state
                        ? (User::query()->withoutSchoolScope()->find($state)?->name ?? '—')
                        : 'Unassigned'),
            ]);
    }
}
