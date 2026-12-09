<?php

namespace App\Modules\ELearning\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\ELearning\Filament\Resources\QuizResource\Pages;
use App\Modules\ELearning\Filament\Resources\QuizResource\RelationManagers\QuestionsRelationManager;
use App\Modules\ELearning\Models\Quiz;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string | UnitEnum | null $navigationGroup = 'E-Learning & CBT';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Quiz / CBT Settings')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()->get()->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])->all())
                            ->searchable()->required(),
                        Select::make('subject_id')->relationship('subject', 'name')->searchable()->preload()->required(),
                        TextInput::make('duration_minutes')->numeric()->integer()->default(30)->minValue(1)->required(),
                        TextInput::make('total_marks')->numeric()->integer()->default(20)->minValue(1)->required(),
                        TextInput::make('pass_mark')->numeric()->integer()->default(10)->minValue(0)->required(),
                        DateTimePicker::make('start_time'),
                        DateTimePicker::make('end_time'),
                        Toggle::make('randomize_questions')->default(true),
                        Toggle::make('is_published')->default(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('subject.name')->label('Subject')->sortable(),
                TextColumn::make('schoolClass.display_name')->label('Class'),
                TextColumn::make('duration_minutes')->label('Duration')->suffix(' min')->sortable(),
                TextColumn::make('questions_count')->label('Questions')->counts('questions')->badge(),
                IconColumn::make('is_published')->label('Published')->boolean()->sortable(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->hidden(fn (Quiz $record): bool => $record->is_published)
                    ->action(function (Quiz $record): void {
                        $record->update(['is_published' => true]);
                        Notification::make()->title('Quiz published.')->success()->send();
                    }),
                Action::make('preview')
                    ->label('Preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->modalHeading(fn (Quiz $record): string => "Preview: {$record->title}")
                    ->modalContent(fn (Quiz $record) => view('elearning::filament.quiz-preview', ['quiz' => $record->load('questions')]))
                    ->modalSubmitAction(false),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getRelations(): array
    {
        return [QuestionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuizzes::route('/'),
            'create' => Pages\CreateQuiz::route('/create'),
            'edit' => Pages\EditQuiz::route('/{record}/edit'),
        ];
    }
}
