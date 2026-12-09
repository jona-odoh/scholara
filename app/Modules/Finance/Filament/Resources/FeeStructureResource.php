<?php

namespace App\Modules\Finance\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Finance\Filament\Resources\FeeStructureResource\Pages;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Services\FeeService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FeeStructureResource extends Resource
{
    protected static ?string $model = FeeStructure::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Fee Structure')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()
                                ->get()
                                ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('term_id')
                            ->label('Term')
                            ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('Tuition, PTA Levy, Uniform'),
                        TextInput::make('amount_kobo')
                            ->label('Amount (Kobo)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->helperText('Stored in integer kobo (e.g. 5000000 = ₦50,000.00).'),
                        DatePicker::make('due_date'),
                        Toggle::make('is_mandatory')
                            ->default(true),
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
                TextColumn::make('schoolClass.display_name')
                    ->label('Class'),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('amount_kobo')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                IconColumn::make('is_mandatory')
                    ->label('Mandatory')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Class')
                    ->options(fn (): array => SchoolClass::query()
                        ->get()
                        ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                        ->all()),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name'),
            ])
            ->recordActions([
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
            'index' => Pages\ListFeeStructures::route('/'),
            'create' => Pages\CreateFeeStructure::route('/create'),
            'edit' => Pages\EditFeeStructure::route('/{record}/edit'),
        ];
    }
}
