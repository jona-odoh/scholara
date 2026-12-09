<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Finance\Services\FeeService;
use App\Modules\SaaS\Filament\Resources\SaaSPlanResource\Pages;
use App\Modules\SaaS\Models\SaaSPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SaaSPlanResource extends Resource
{
    protected static ?string $model = SaaSPlan::class;

    protected static ?string $navigationLabel = 'SaaS Plans';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'SaaS Platform';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('SaaS Plan Configuration')
                    ->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('slug')->required()->unique(ignoreRecord: true),
                        TextInput::make('price_kobo')->label('Price (Kobo)')->numeric()->minValue(0)->default(0)->required(),
                        Select::make('billing_cycle')->options(['monthly' => 'Monthly', 'termly' => 'Termly (4 Months)', 'yearly' => 'Yearly'])->required(),
                        TextInput::make('duration_days')->numeric()->minValue(1)->default(30)->required(),
                        TextInput::make('max_students')->numeric()->minValue(1)->default(100)->required(),
                        TextInput::make('max_staff')->numeric()->minValue(1)->default(20)->required(),
                        TextInput::make('max_storage_mb')->numeric()->minValue(10)->default(500)->required(),
                        TextInput::make('max_branches')->numeric()->minValue(1)->default(1)->required(),
                        TagsInput::make('features')->placeholder('cbt, ai, hostel, transport'),
                        Toggle::make('is_active')->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->sortable(),
                TextColumn::make('price_kobo')->label('Price')->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('billing_cycle')->badge(),
                TextColumn::make('max_students')->label('Max Students')->numeric(),
                TextColumn::make('max_storage_mb')->label('Storage (MB)')->numeric(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSaaSPlans::route('/'),
            'create' => Pages\CreateSaaSPlan::route('/create'),
            'edit' => Pages\EditSaaSPlan::route('/{record}/edit'),
        ];
    }
}
