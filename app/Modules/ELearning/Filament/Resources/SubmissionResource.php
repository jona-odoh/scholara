<?php

namespace App\Modules\ELearning\Filament\Resources;

use App\Modules\Core\Models\User;
use App\Modules\ELearning\Filament\Resources\SubmissionResource\Pages;
use App\Modules\ELearning\Models\Submission;
use App\Modules\ELearning\Services\ELearningService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SubmissionResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string | UnitEnum | null $navigationGroup = 'E-Learning & CBT';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')->label('Student')->searchable(['first_name', 'last_name']),
                TextColumn::make('assignment.title')->label('Assignment')->searchable()->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'graded' => 'success',
                        'late' => 'danger',
                        'submitted' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('score')->placeholder('—')->sortable(),
                TextColumn::make('submitted_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'submitted' => 'Submitted',
                    'late' => 'Late',
                    'graded' => 'Graded',
                ]),
            ])
            ->recordActions([
                Action::make('grade')
                    ->label('Grade')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->form([
                        TextInput::make('score')->numeric()->required()->minValue(0),
                        Textarea::make('feedback')->rows(3),
                    ])
                    ->action(function (Submission $record, array $data): void {
                        /** @var User $teacher */
                        $teacher = Auth::user();
                        app(ELearningService::class)->gradeSubmission(
                            submissionId: $record->getKey(),
                            score: (float) $data['score'],
                            feedback: $data['feedback'] ?? null,
                            teacher: $teacher,
                        );
                        Notification::make()->title('Submission graded.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSubmissions::route('/')];
    }
}
