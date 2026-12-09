<?php

namespace App\Modules\Academics\Filament\Resources;

use App\Modules\Academics\Filament\Resources\SubjectResource\Pages;
use App\Modules\Academics\Models\Subject;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string | UnitEnum | null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Subject Details')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('code')
                            ->required()
                            ->maxLength(32)
                            ->placeholder('MTH101'),
                        Select::make('department')
                            ->options([
                                'Science' => 'Science',
                                'Arts' => 'Arts',
                                'Commercial' => 'Commercial',
                                'General' => 'General',
                            ])
                            ->default('General')
                            ->required(),
                        Toggle::make('is_core')
                            ->label('Core Subject')
                            ->default(true),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('department')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Science' => 'info',
                        'Arts' => 'warning',
                        'Commercial' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('is_core')
                    ->label('Core')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->options([
                        'Science' => 'Science',
                        'Arts' => 'Arts',
                        'Commercial' => 'Commercial',
                        'General' => 'General',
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
            'index' => Pages\ListSubjects::route('/'),
            'create' => Pages\CreateSubject::route('/create'),
            'edit' => Pages\EditSubject::route('/{record}/edit'),
        ];
    }
}
