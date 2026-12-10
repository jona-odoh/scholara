<?php

namespace App\Modules\Core\Filament\Resources;

use App\Modules\Core\Filament\Resources\SchoolResource\Pages;
use App\Modules\Core\Models\School;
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

class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string | UnitEnum | null $navigationGroup = 'Core';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('School Profile')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Select::make('school_group_id')
                            ->label('School Group')
                            ->relationship('group', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('parent_school_id')
                            ->label('Parent Branch')
                            ->relationship('parent', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('branch_code')
                            ->maxLength(32)
                            ->placeholder('e.g. LEK-01'),
                        Select::make('school_type')
                            ->options([
                                'nursery' => 'Nursery',
                                'primary' => 'Primary',
                                'secondary' => 'Secondary',
                                'university' => 'University',
                                'vocational' => 'Vocational / Skills',
                                'islamic' => 'Islamic / Madrasah',
                                'montessori' => 'Montessori',
                                'special_needs' => 'Special Needs (IEP)',
                                'mixed' => 'Mixed School',
                            ])
                            ->default('secondary')
                            ->required(),
                        Toggle::make('is_main_branch')
                            ->default(true),
                        TextInput::make('code')
                            ->maxLength(32)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to auto-generate a unique school code.'),
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to auto-generate from name.'),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(32),
                        TextInput::make('domain')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('timezone')
                            ->default('UTC')
                            ->required()
                            ->maxLength(64),
                        TextInput::make('currency')
                            ->default('USD')
                            ->required()
                            ->maxLength(3),
                        Textarea::make('address')
                            ->columnSpanFull()
                            ->rows(3),
                        Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label('Group')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('branch_code')
                    ->label('Branch Code')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('timezone')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('currency')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('school_group_id')
                    ->label('School Group')
                    ->relationship('group', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->recordActions([
                Action::make('exportData')
                    ->label('Export School Data')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('info')
                    ->action(function (School $record) {
                        $zipPath = app(\App\Modules\SaaS\Services\SaaSExportService::class)->exportSchoolData((int) $record->getKey());

                        return response()->download($zipPath);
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
            'index' => Pages\ListSchools::route('/'),
            'create' => Pages\CreateSchool::route('/create'),
            'edit' => Pages\EditSchool::route('/{record}/edit'),
        ];
    }
}
