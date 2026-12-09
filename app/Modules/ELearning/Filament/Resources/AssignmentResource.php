<?php

namespace App\Modules\ELearning\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\ELearning\Filament\Resources\AssignmentResource\Pages;
use App\Modules\ELearning\Filament\Resources\AssignmentResource\RelationManagers\SubmissionsRelationManager;
use App\Modules\ELearning\Models\Assignment;
use App\Modules\ELearning\Services\ELearningService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
use Filament\Tables\Table;
use UnitEnum;

class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'E-Learning & CBT';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assignment Details')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()->get()->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])->all())
                            ->searchable()->required(),
                        Select::make('subject_id')->relationship('subject', 'name')->searchable()->preload()->required(),
                        DateTimePicker::make('due_date')->required(),
                        TextInput::make('max_score')->numeric()->integer()->default(100)->minValue(1)->required(),
                        Textarea::make('instructions')->required()->rows(4)->columnSpanFull(),
                        FileUpload::make('attachment_path')->directory('elearning/assignments')->columnSpanFull(),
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
                TextColumn::make('due_date')->dateTime()->sortable(),
                TextColumn::make('submissions_count')->label('Submissions')->counts('submissions')->badge(),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->hidden(fn (Assignment $record): bool => $record->is_published)
                    ->action(function (Assignment $record): void {
                        app(ELearningService::class)->publishAssignment($record);
                        Notification::make()->title('Assignment published.')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getRelations(): array
    {
        return [SubmissionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssignments::route('/'),
            'create' => Pages\CreateAssignment::route('/create'),
            'edit' => Pages\EditAssignment::route('/{record}/edit'),
        ];
    }
}
