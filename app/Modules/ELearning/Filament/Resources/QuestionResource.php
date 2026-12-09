<?php

namespace App\Modules\ELearning\Filament\Resources;

use App\Modules\ELearning\Filament\Resources\QuestionResource\Pages;
use App\Modules\ELearning\Models\Question;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string | UnitEnum | null $navigationGroup = 'E-Learning & CBT';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Question Details')
                    ->schema([
                        Select::make('quiz_id')->relationship('quiz', 'title')->searchable()->preload()->required(),
                        Select::make('type')
                            ->options([
                                'mcq' => 'Multiple Choice (MCQ)',
                                'true_false' => 'True / False',
                                'short_answer' => 'Short Answer',
                            ])
                            ->default('mcq')->required(),
                        Textarea::make('question_text')->required()->rows(3)->columnSpanFull(),
                        KeyValue::make('options')->label('Options (e.g. A => Answer 1)')->columnSpanFull(),
                        TextInput::make('correct_answer')->required()->helperText('For MCQ enter option key (e.g. A), for True/False enter true or false.'),
                        TextInput::make('marks')->numeric()->integer()->default(1)->minValue(1)->required(),
                        TextInput::make('order')->numeric()->integer()->default(1)->minValue(1),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('quiz.title')->label('Quiz')->searchable()->sortable(),
                TextColumn::make('question_text')->label('Question')->limit(60)->searchable(),
                TextColumn::make('type')->badge()->formatStateUsing(fn (string $state): string => strtoupper(str_replace('_', ' ', $state))),
                TextColumn::make('marks')->numeric()->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestions::route('/'),
            'create' => Pages\CreateQuestion::route('/create'),
            'edit' => Pages\EditQuestion::route('/{record}/edit'),
        ];
    }
}
