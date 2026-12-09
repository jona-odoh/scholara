<?php

namespace App\Modules\Admission\Filament\Resources;

use App\Modules\Admission\Filament\Resources\StudentResource\Pages;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Admission\Services\IDCardService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'Admission';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Personal Info')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('admission_no')
                            ->required()
                            ->maxLength(64),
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
                            ->required(),
                        DatePicker::make('admission_date')
                            ->default(now())
                            ->required(),
                        TextInput::make('class_id')
                            ->label('Class')
                            ->maxLength(64),
                        TextInput::make('arm')
                            ->maxLength(32),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'suspended' => 'Suspended',
                                'graduated' => 'Graduated',
                                'withdrawn' => 'Withdrawn',
                                'transferred' => 'Transferred',
                            ])
                            ->default('active')
                            ->required(),
                        FileUpload::make('photo_path')
                            ->label('Student Photo')
                            ->image()
                            ->directory('students/photos')
                            ->visibility('public'),
                        Textarea::make('address')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Guardian')
                    ->schema([
                        Select::make('parent_id')
                            ->label('Parent / Guardian')
                            ->relationship('parent', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make('Medical')
                    ->schema([
                        Select::make('blood_group')
                            ->options([
                                'A+' => 'A+',
                                'A-' => 'A-',
                                'B+' => 'B+',
                                'B-' => 'B-',
                                'AB+' => 'AB+',
                                'AB-' => 'AB-',
                                'O+' => 'O+',
                                'O-' => 'O-',
                            ]),
                        Select::make('genotype')
                            ->options([
                                'AA' => 'AA',
                                'AS' => 'AS',
                                'SS' => 'SS',
                                'AC' => 'AC',
                                'SC' => 'SC',
                            ]),
                        Textarea::make('allergies')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('medical_notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Emergency')
                    ->schema([
                        TextInput::make('emergency_contact_name')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('emergency_contact_phone')
                            ->tel()
                            ->required()
                            ->maxLength(32),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Photo')
                    ->circular()
                    ->defaultImageUrl(fn (): string => 'https://ui-avatars.com/api/?name=Student&background=1A1B4B&color=E9B44C'),
                TextColumn::make('full_name')
                    ->label('Full Name')
                    ->searchable(['first_name', 'middle_name', 'last_name'])
                    ->sortable(['first_name']),
                TextColumn::make('admission_no')
                    ->label('Admission No')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('class_id')
                    ->label('Class')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('gender')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'graduated' => 'info',
                        'withdrawn' => 'danger',
                        'transferred' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label('Parent')
                    ->searchable(['name', 'phone'])
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'graduated' => 'Graduated',
                        'withdrawn' => 'Withdrawn',
                        'transferred' => 'Transferred',
                    ]),
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->options(fn (): array => Student::query()
                        ->whereNotNull('class_id')
                        ->distinct()
                        ->pluck('class_id', 'class_id')
                        ->all()),
                SelectFilter::make('gender')
                    ->options([
                        'male' => 'Male',
                        'female' => 'Female',
                        'other' => 'Other',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('generateIdCard')
                    ->label('ID Card')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->color('info')
                    ->action(function (Student $record) {
                        $path = app(IDCardService::class)->generate($record);

                        return response()->download($path, "{$record->admission_no}.pdf");
                    }),
                Action::make('transferClass')
                    ->label('Transfer Class')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('warning')
                    ->form([
                        TextInput::make('new_class')
                            ->label('New Class')
                            ->required()
                            ->maxLength(64),
                        TextInput::make('arm')
                            ->label('Arm (Optional)')
                            ->maxLength(32),
                    ])
                    ->action(function (Student $record, array $data): void {
                        app(AdmissionService::class)->transfer(
                            $record,
                            (string) $data['new_class'],
                            $data['arm'] ?? null,
                        );

                        Notification::make()
                            ->title("Student transferred to {$data['new_class']}.")
                            ->success()
                            ->send();
                    }),
                Action::make('withdraw')
                    ->label('Withdraw')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->visible(fn (Student $record): bool => $record->status !== 'withdrawn')
                    ->form([
                        Textarea::make('reason')
                            ->label('Withdrawal Reason')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Student $record, array $data): void {
                        app(AdmissionService::class)->withdraw($record, (string) $data['reason']);

                        Notification::make()
                            ->title('Student withdrawn and login deactivated.')
                            ->warning()
                            ->send();
                    }),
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
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'view' => Pages\ViewStudent::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
