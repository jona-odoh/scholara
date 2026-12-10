<?php

namespace App\Modules\Parity\Filament\Resources;

use App\Modules\Parity\Filament\Resources\EventResource\Pages;
use App\Modules\Parity\Models\SchoolEvent;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = SchoolEvent::class;

    protected static ?string $navigationLabel = 'Events';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string | UnitEnum | null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('School Event')
                    ->schema([
                        TextInput::make('title')->required(),
                        Select::make('audience')->options(['all' => 'Everyone', 'teachers' => 'Teachers', 'parents' => 'Parents', 'students' => 'Students'])->default('all')->required(),
                        DateTimePicker::make('starts_at')->required(),
                        DateTimePicker::make('ends_at'),
                        TextInput::make('location'),
                        Textarea::make('description')->columnSpanFull()->rows(3),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('starts_at')->dateTime('M d, Y H:i')->sortable(),
                TextColumn::make('location')->placeholder('—'),
                TextColumn::make('audience')->badge(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
        ];
    }
}
