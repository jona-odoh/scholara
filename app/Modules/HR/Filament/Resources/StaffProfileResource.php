<?php

namespace App\Modules\HR\Filament\Resources;

use App\Modules\Core\Models\User;
use App\Modules\HR\Filament\Resources\StaffProfileResource\Pages;
use App\Modules\HR\Filament\Resources\StaffProfileResource\RelationManagers\PayrollsRelationManager;
use App\Modules\HR\Models\StaffProfile;
use App\Modules\HR\Services\HRService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class StaffProfileResource extends Resource
{
    protected static ?string $model = StaffProfile::class;

    protected static ?string $navigationLabel = 'Staff Profiles';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string | UnitEnum | null $navigationGroup = 'HR & Payroll';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Personal')
                    ->schema([
                        Select::make('user_id')
                            ->label('User Account')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('staff_no')
                            ->label('Staff No')
                            ->maxLength(32)
                            ->helperText('Leave blank on create to auto-generate STF-YEAR-XXXX.'),
                        TextInput::make('qualification')
                            ->placeholder('NCE, B.Ed, B.Sc, M.Ed')
                            ->maxLength(64),
                    ])
                    ->columns(2),
                Section::make('Employment')
                    ->schema([
                        Select::make('department')
                            ->options([
                                'Academic' => 'Academic',
                                'Admin' => 'Admin',
                                'Non-Academic' => 'Non-Academic',
                            ])
                            ->default('Academic')
                            ->required(),
                        Select::make('position')
                            ->options([
                                'Principal' => 'Principal',
                                'HOD' => 'HOD',
                                'Teacher' => 'Teacher',
                                'Bursar' => 'Bursar',
                                'HR' => 'HR',
                                'Librarian' => 'Librarian',
                                'Driver' => 'Driver',
                                'Cleaner' => 'Cleaner',
                            ])
                            ->required(),
                        Select::make('employment_type')
                            ->options([
                                'full_time' => 'Full Time',
                                'part_time' => 'Part Time',
                                'contract' => 'Contract',
                            ])
                            ->default('full_time')
                            ->required(),
                        DatePicker::make('date_joined')
                            ->default(now())
                            ->required(),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'on_leave' => 'On Leave',
                                'suspended' => 'Suspended',
                                'terminated' => 'Terminated',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Bank')
                    ->schema([
                        TextInput::make('bank_name')->maxLength(120),
                        TextInput::make('account_number')->maxLength(32),
                        TextInput::make('account_name')->maxLength(150),
                        TextInput::make('pension_pfa')->label('Pension PFA')->maxLength(120),
                        TextInput::make('tax_id')->label('Tax ID')->maxLength(64),
                    ])
                    ->columns(2),
                Section::make('Salary')
                    ->schema([
                        TextInput::make('basic_salary_kobo')
                            ->label('Basic Salary (Kobo)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->helperText('Stored in integer kobo (e.g. 10000000 = ₦100,000.00).'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('staff_no')
                    ->label('Staff No')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position')
                    ->badge()
                    ->sortable(),
                TextColumn::make('department')
                    ->sortable(),
                TextColumn::make('employment_type')
                    ->label('Type')
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString()),
                TextColumn::make('basic_salary_kobo')
                    ->label('Basic Salary')
                    ->formatStateUsing(fn (int $state): string => \App\Modules\Finance\Services\FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'on_leave' => 'warning',
                        'suspended', 'terminated' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('position')
                    ->options([
                        'Principal' => 'Principal',
                        'HOD' => 'HOD',
                        'Teacher' => 'Teacher',
                        'Bursar' => 'Bursar',
                        'HR' => 'HR',
                        'Librarian' => 'Librarian',
                        'Driver' => 'Driver',
                        'Cleaner' => 'Cleaner',
                    ]),
                SelectFilter::make('department')
                    ->options([
                        'Academic' => 'Academic',
                        'Admin' => 'Admin',
                        'Non-Academic' => 'Non-Academic',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'on_leave' => 'On Leave',
                        'suspended' => 'Suspended',
                        'terminated' => 'Terminated',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('createAppraisal')
                    ->label('Create Appraisal')
                    ->icon(Heroicon::OutlinedStar)
                    ->color('warning')
                    ->form([
                        TextInput::make('period')->default(date('Y').' Term 1')->required(),
                        TextInput::make('punctuality_score')->numeric()->minValue(1)->maxValue(5)->default(4)->required(),
                        TextInput::make('syllabus_coverage_score')->numeric()->minValue(1)->maxValue(5)->default(4)->required(),
                        TextInput::make('student_pass_rate_score')->numeric()->minValue(1)->maxValue(5)->default(4)->required(),
                        TextInput::make('discipline_score')->numeric()->minValue(1)->maxValue(5)->default(4)->required(),
                        Textarea::make('comments')->rows(3),
                    ])
                    ->action(function (StaffProfile $record, array $data): void {
                        /** @var User $reviewer */
                        $reviewer = Auth::user();
                        app(HRService::class)->createAppraisal((int) $record->user_id, $reviewer, $data);

                        Notification::make()->title('Staff appraisal created.')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PayrollsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaffProfiles::route('/'),
            'create' => Pages\CreateStaffProfile::route('/create'),
            'edit' => Pages\EditStaffProfile::route('/{record}/edit'),
        ];
    }
}
