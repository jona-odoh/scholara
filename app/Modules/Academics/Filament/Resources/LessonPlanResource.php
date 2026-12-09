<?php

namespace App\Modules\Academics\Filament\Resources;

use App\Modules\Academics\Filament\Resources\LessonPlanResource\Pages;
use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Academics\Services\AcademicsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class LessonPlanResource extends Resource
{
    protected static ?string $model = LessonPlan::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lesson Plan Details')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('term_id')
                            ->relationship('term', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('class_id')
                            ->label('Class')
                            ->relationship('schoolClass', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('subject_id')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('teacher_id')
                            ->relationship('teacher', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('week')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(14)
                            ->required(),
                        TextInput::make('topic')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('objectives')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('materials')
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'submitted' => 'Submitted',
                                'approved' => 'Approved',
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('teacher.name')
                    ->label('Teacher')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('week')
                    ->label('Week')
                    ->formatStateUsing(fn (int $state): string => "Week {$state}")
                    ->sortable(),
                TextColumn::make('topic')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'warning',
                        'approved' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'approved' => 'Approved',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (LessonPlan $record): bool => $record->status !== 'approved'
                        && Auth::user() !== null
                        && Gate::forUser(Auth::user())->allows('approve', $record))
                    ->requiresConfirmation()
                    ->action(function (LessonPlan $record): void {
                        app(AcademicsService::class)->approveLessonPlan($record);

                        Notification::make()
                            ->title('Lesson plan approved.')
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListLessonPlans::route('/'),
            'create' => Pages\CreateLessonPlan::route('/create'),
            'edit' => Pages\EditLessonPlan::route('/{record}/edit'),
        ];
    }
}
