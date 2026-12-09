<?php

namespace App\Modules\Academics\Filament\Resources\SchoolClassResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $title = 'Students';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('admission_no')
            ->columns([
                TextColumn::make('admission_no')
                    ->label('Admission No')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('full_name')
                    ->label('Student Name')
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('gender')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ]);
    }
}
