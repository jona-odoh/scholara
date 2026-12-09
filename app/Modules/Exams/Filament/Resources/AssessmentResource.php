<?php

namespace App\Modules\Exams\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Exams\Filament\Resources\AssessmentResource\Pages;
use App\Modules\Exams\Models\Assessment;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AssessmentResource extends Resource
{
    protected static ?string $model = Assessment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Exams';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assessment Details')
                    ->schema([
                        Select::make('term_id')
                            ->label('Term')
                            ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()
                                ->get()
                                ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('subject_id')
                            ->label('Subject')
                            ->options(fn (): array => Subject::query()->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('type')
                            ->options([
                                'ca1' => 'CA 1 (20)',
                                'ca2' => 'CA 2 (20)',
                                'exam' => 'Exam (60)',
                                'practical' => 'Practical (20)',
                                'midterm' => 'Midterm (20)',
                            ])
                            ->required(),
                        TextInput::make('max_score')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(20)
                            ->required(),
                        DatePicker::make('due_date'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->sortable(),
                TextColumn::make('max_score')
                    ->label('Max Score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->options(fn (): array => SchoolClass::query()
                        ->get()
                        ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                        ->all()),
                SelectFilter::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name'),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name'),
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
            'index' => Pages\ListAssessments::route('/'),
            'create' => Pages\CreateAssessment::route('/create'),
            'edit' => Pages\EditAssessment::route('/{record}/edit'),
        ];
    }
}
