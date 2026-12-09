<?php

namespace App\Modules\ELearning\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\ELearning\Filament\Resources\LessonResource\Pages;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Services\ELearningService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string | UnitEnum | null $navigationGroup = 'E-Learning & CBT';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lesson Content')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()->get()->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])->all())
                            ->searchable()->required(),
                        Select::make('subject_id')
                            ->relationship('subject', 'name')
                            ->searchable()->preload()->required(),
                        Select::make('type')
                            ->options([
                                'video' => 'Video (YouTube/File)',
                                'pdf' => 'PDF Document',
                                'text' => 'Text Lesson',
                                'link' => 'External Link',
                            ])
                            ->default('text')->required(),
                        TextInput::make('duration_minutes')->numeric()->integer()->minValue(1),
                        TextInput::make('content_url')->label('Content URL (YouTube / Link)')->url()->maxLength(255),
                        FileUpload::make('content_path')->label('Upload PDF / Video')->directory('elearning/lessons'),
                        Textarea::make('description')->rows(4)->columnSpanFull(),
                        Toggle::make('is_published')->label('Published')->default(false),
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
                TextColumn::make('type')->badge()->formatStateUsing(fn (string $state): string => strtoupper($state)),
                IconColumn::make('is_published')->label('Published')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(['video' => 'Video', 'pdf' => 'PDF', 'text' => 'Text', 'link' => 'Link']),
                TernaryFilter::make('is_published')->label('Published'),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->hidden(fn (Lesson $record): bool => $record->is_published)
                    ->action(function (Lesson $record): void {
                        app(ELearningService::class)->publishLesson($record);
                        Notification::make()->title('Lesson published.')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
