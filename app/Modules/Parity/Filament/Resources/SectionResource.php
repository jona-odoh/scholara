<?php

namespace App\Modules\Parity\Filament\Resources;

use App\Modules\Parity\Filament\Resources\SectionResource\Pages;
use App\Modules\Parity\Models\Section as ClassSection;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SectionResource extends Resource
{
    protected static ?string $model = ClassSection::class;

    protected static ?string $navigationLabel = 'Sections';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string | UnitEnum | null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Class Section / Arm')
                    ->schema([
                        Select::make('class_id')->label('Class')->relationship('schoolClass', 'name')->searchable()->preload()->required(),
                        TextInput::make('name')->required()->maxLength(32)->placeholder('A, B, C'),
                        TextInput::make('capacity')->numeric()->minValue(1)->default(30)->required(),
                        Select::make('teacher_id')->label('Section Teacher')->relationship('teacher', 'name')->searchable()->preload(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('schoolClass.display_name')->label('Class')->sortable(['class_id']),
                TextColumn::make('name')->badge()->searchable(),
                TextColumn::make('capacity')->numeric(),
                TextColumn::make('teacher.name')->label('Teacher')->placeholder('—'),
                TextColumn::make('students_count')->counts('students')->label('Students'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSections::route('/'),
            'create' => Pages\CreateSection::route('/create'),
            'edit' => Pages\EditSection::route('/{record}/edit'),
        ];
    }
}
