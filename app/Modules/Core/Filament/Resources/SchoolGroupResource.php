<?php

namespace App\Modules\Core\Filament\Resources;

use App\Modules\Core\Filament\Resources\SchoolGroupResource\Pages;
use App\Modules\Core\Models\SchoolGroup;
use App\Modules\Core\Services\BranchService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SchoolGroupResource extends Resource
{
    protected static ?string $model = SchoolGroup::class;

    protected static ?string $navigationLabel = 'School Groups';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string | UnitEnum | null $navigationGroup = 'Core';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('School Group Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Select::make('owner_id')
                            ->label('Group Owner')
                            ->relationship('owner', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('subscription_plan')
                            ->options([
                                'free' => 'Free',
                                'basic' => 'Basic',
                                'premium' => 'Premium',
                            ])
                            ->default('basic')
                            ->required(),
                        TextInput::make('max_schools')
                            ->numeric()
                            ->minValue(1)
                            ->default(5)
                            ->required(),
                        TextInput::make('max_students')
                            ->numeric()
                            ->minValue(10)
                            ->default(1500)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->searchable(),
                TextColumn::make('subscription_plan')
                    ->label('Plan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'premium' => 'success',
                        'basic' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('max_schools')
                    ->label('Max Branches')
                    ->numeric(),
                TextColumn::make('schools_count')
                    ->counts('schools')
                    ->label('Branches')
                    ->badge()
                    ->color('primary'),
            ])
            ->recordActions([
                Action::make('createBranch')
                    ->label('Create Branch')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->schema([
                        TextInput::make('name')
                            ->label('Branch Name')
                            ->required()
                            ->placeholder('e.g. Scholara Ikeja Campus'),
                        TextInput::make('branch_code')
                            ->label('Branch Code')
                            ->placeholder('e.g. IKE-02'),
                        Textarea::make('address')
                            ->rows(2),
                        Toggle::make('copy_settings')
                            ->label('Copy subjects, classes, and fee structures from Main Branch')
                            ->default(true),
                    ])
                    ->action(function (SchoolGroup $record, array $data, BranchService $service): void {
                        $branch = $service->createBranch(
                            groupId: (int) $record->getKey(),
                            data: $data,
                            copySettings: (bool) ($data['copy_settings'] ?? false),
                        );

                        Notification::make()
                            ->title("Branch '{$branch->name}' ({$branch->branch_code}) created.")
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
            'index' => Pages\ListSchoolGroups::route('/'),
            'create' => Pages\CreateSchoolGroup::route('/create'),
            'edit' => Pages\EditSchoolGroup::route('/{record}/edit'),
        ];
    }
}
