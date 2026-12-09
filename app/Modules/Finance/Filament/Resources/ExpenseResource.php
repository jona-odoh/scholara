<?php

namespace App\Modules\Finance\Filament\Resources;

use App\Modules\Finance\Filament\Resources\ExpenseResource\Pages;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Services\FeeService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Expense Entry')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('category')
                            ->options([
                                'Salary' => 'Salary',
                                'Maintenance' => 'Maintenance',
                                'Stationery' => 'Stationery',
                                'Utilities' => 'Utilities',
                                'Other' => 'Other',
                            ])
                            ->required(),
                        TextInput::make('amount_kobo')
                            ->label('Amount (Kobo)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        DatePicker::make('expense_date')
                            ->default(now())
                            ->required(),
                        Select::make('spent_by')
                            ->relationship('spender', 'name')
                            ->searchable()
                            ->preload(),
                        FileUpload::make('receipt_path')
                            ->directory('finance/expenses'),
                        Textarea::make('description')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('amount_kobo')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('description')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('expense_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('spender.name')
                    ->label('Spent By')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options([
                        'Salary' => 'Salary',
                        'Maintenance' => 'Maintenance',
                        'Stationery' => 'Stationery',
                        'Utilities' => 'Utilities',
                        'Other' => 'Other',
                    ]),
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
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
