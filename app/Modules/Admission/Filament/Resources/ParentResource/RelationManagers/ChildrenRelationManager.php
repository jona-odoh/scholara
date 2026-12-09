<?php

namespace App\Modules\Admission\Filament\Resources\ParentResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChildrenRelationManager extends RelationManager
{
    protected static string $relationship = 'children';

    protected static ?string $title = 'Children';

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
                TextColumn::make('class_id')
                    ->label('Class'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'withdrawn' => 'danger',
                        default => 'gray',
                    }),
            ]);
    }
}
