<?php

namespace App\Modules\Parity\Filament\Resources;

use App\Modules\Parity\Filament\Resources\FrontendPageResource\Pages;
use App\Modules\Parity\Models\FrontendPage;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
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

class FrontendPageResource extends Resource
{
    protected static ?string $model = FrontendPage::class;

    protected static ?string $navigationLabel = 'Frontend Pages';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string | UnitEnum | null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('CMS Page')
                    ->schema([
                        TextInput::make('title')->required(),
                        TextInput::make('slug')->required(),
                        Toggle::make('is_public')->default(true),
                        RichEditor::make('content')->required()->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('slug')->badge(),
                IconColumn::make('is_public')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFrontendPages::route('/'),
            'create' => Pages\CreateFrontendPage::route('/create'),
            'edit' => Pages\EditFrontendPage::route('/{record}/edit'),
        ];
    }
}
