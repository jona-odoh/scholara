<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Universal\Filament\Resources\SkillAssessmentResource\Pages;
use App\Modules\Universal\Models\SkillAssessment;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SkillAssessmentResource extends Resource
{
    protected static ?string $model = SkillAssessment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string | UnitEnum | null $navigationGroup = 'Vocational';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return SkillModuleResource::shouldRegisterNavigation();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Competency Assessment')
                    ->schema([
                        Select::make('skill_module_id')->label('Skill Module')->relationship('skillModule', 'title')->searchable()->preload()->required(),
                        Select::make('student_id')
                            ->label('Trainee')
                            ->options(fn (): array => Student::query()->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('theory_score')->label('Theory (Max 40)')->numeric()->minValue(0)->maxValue(40)->required(),
                        TextInput::make('practical_score')->label('Practical (Max 60)')->numeric()->minValue(0)->maxValue(60)->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Trainee')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('skillModule.title')->label('Module')->searchable(),
                TextColumn::make('theory_score')->label('Theory'),
                TextColumn::make('practical_score')->label('Practical'),
                TextColumn::make('total')->label('Total'),
                TextColumn::make('competency')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'competent' ? 'success' : 'warning')
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSkillAssessments::route('/'),
            'create' => Pages\CreateSkillAssessment::route('/create'),
        ];
    }
}
