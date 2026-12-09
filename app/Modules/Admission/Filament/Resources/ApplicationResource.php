<?php

namespace App\Modules\Admission\Filament\Resources;

use App\Modules\Admission\Filament\Resources\ApplicationResource\Pages;
use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Admission\Services\IDCardService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string | UnitEnum | null $navigationGroup = 'Admission';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Applicant Information')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('first_name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('middle_name')
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->required()
                            ->maxLength(100),
                        Select::make('gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ])
                            ->required(),
                        DatePicker::make('dob')
                            ->label('Date of Birth')
                            ->before('today')
                            ->required(),
                        TextInput::make('class_applying_for')
                            ->required()
                            ->maxLength(64)
                            ->placeholder('e.g. JSS1, Grade 5'),
                        TextInput::make('term')
                            ->maxLength(64)
                            ->placeholder('e.g. First Term'),
                        TextInput::make('previous_school')
                            ->maxLength(255),
                        Textarea::make('address')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Guardian Details')
                    ->schema([
                        TextInput::make('guardian_name')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('guardian_phone')
                            ->tel()
                            ->required()
                            ->maxLength(32),
                        TextInput::make('guardian_email')
                            ->email()
                            ->required()
                            ->maxLength(150),
                        Select::make('guardian_relationship')
                            ->options([
                                'father' => 'Father',
                                'mother' => 'Mother',
                                'guardian' => 'Guardian',
                                'other' => 'Other',
                            ])
                            ->default('guardian')
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Evaluation & Status')
                    ->schema([
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'invited_for_test' => 'Invited For Test',
                                'offered' => 'Offered',
                                'accepted' => 'Accepted',
                                'enrolled' => 'Enrolled',
                                'rejected' => 'Rejected',
                            ])
                            ->default('pending')
                            ->disabledOn('create'),
                        TextInput::make('entrance_score')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100),
                        Textarea::make('interview_notes')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_code')
                    ->label('Ref')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('full_name')
                    ->label('Full Name')
                    ->searchable(['first_name', 'middle_name', 'last_name'])
                    ->sortable(['first_name']),
                TextColumn::make('class_applying_for')
                    ->label('Class')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('guardian_phone')
                    ->label('Guardian Phone')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'invited_for_test' => 'info',
                        'offered' => 'warning',
                        'accepted', 'enrolled' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString())
                    ->sortable(),
                TextColumn::make('entrance_score')
                    ->label('Score')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'invited_for_test' => 'Invited For Test',
                        'offered' => 'Offered',
                        'accepted' => 'Accepted',
                        'enrolled' => 'Enrolled',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('class_applying_for')
                    ->label('Class')
                    ->options(fn (): array => Application::query()
                        ->distinct()
                        ->pluck('class_applying_for', 'class_applying_for')
                        ->all()),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('applied_from')->label('Applied From'),
                        DatePicker::make('applied_until')->label('Applied Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['applied_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['applied_until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('inviteForTest')
                    ->label('Invite For Test')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('info')
                    ->visible(fn (Application $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Application $record): void {
                        app(AdmissionService::class)->inviteForTest($record);

                        Notification::make()
                            ->title('Applicant invited for entrance test.')
                            ->success()
                            ->send();
                    }),
                Action::make('makeOffer')
                    ->label('Make Offer')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('warning')
                    ->visible(fn (Application $record): bool => in_array($record->status, ['pending', 'invited_for_test'], true))
                    ->form([
                        TextInput::make('entrance_score')
                            ->label('Entrance Score')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        Textarea::make('interview_notes')
                            ->label('Interview Notes')
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        app(AdmissionService::class)->makeOffer(
                            $record,
                            (float) $data['entrance_score'],
                            (string) ($data['interview_notes'] ?? ''),
                        );

                        Notification::make()
                            ->title('Admission offer recorded.')
                            ->success()
                            ->send();
                    }),
                Action::make('admit')
                    ->label('Admit')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Application $record): bool => ! in_array($record->status, ['enrolled', 'rejected'], true))
                    ->requiresConfirmation()
                    ->action(function (Application $record) {
                        $student = app(AdmissionService::class)->admit($record);
                        $cardPath = app(IDCardService::class)->getCardPath($student);

                        Notification::make()
                            ->title("Student admitted ({$student->admission_no})")
                            ->body('Parent account, student record, and ID Card PDF generated.')
                            ->success()
                            ->send();

                        return response()->download($cardPath, "{$student->admission_no}.pdf");
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Application $record): bool => ! in_array($record->status, ['enrolled', 'rejected'], true))
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Application $record, array $data): void {
                        app(AdmissionService::class)->reject($record, (string) $data['reason']);

                        Notification::make()
                            ->title('Application rejected.')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkInvite')
                        ->label('Bulk Invite')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $count = app(AdmissionService::class)->bulkInviteForTest($records);

                            Notification::make()
                                ->title("Invited {$count} pending applicant(s) for test.")
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApplications::route('/'),
            'create' => Pages\CreateApplication::route('/create'),
            'view' => Pages\ViewApplication::route('/{record}'),
            'edit' => Pages\EditApplication::route('/{record}/edit'),
        ];
    }
}
