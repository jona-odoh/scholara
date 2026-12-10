<?php

namespace App\Modules\Parity\Filament\Resources;

use App\Modules\Parity\Filament\Resources\LiveClassResource\Pages;
use App\Modules\Parity\Models\LiveClass;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LiveClassResource extends Resource
{
    protected static ?string $model = LiveClass::class;

    protected static ?string $navigationLabel = 'Live Classes';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string | UnitEnum | null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Live Class Session')
                    ->schema([
                        TextInput::make('title')->required(),
                        Select::make('class_id')->label('Class')->relationship('schoolClass', 'name')->searchable()->preload()->required(),
                        Select::make('subject_id')->relationship('subject', 'name')->searchable()->preload()->required(),
                        Select::make('teacher_id')->relationship('teacher', 'name')->searchable()->preload()->required(),
                        Select::make('platform')->options(['zoom' => 'Zoom', 'google_meet' => 'Google Meet'])->default('zoom')->required(),
                        TextInput::make('meeting_url')->url()->required()->placeholder('https://zoom.us/j/...'),
                        DateTimePicker::make('scheduled_at')->required(),
                        TextInput::make('duration')->numeric()->default(45)->suffix('min')->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('schoolClass.display_name')->label('Class'),
                TextColumn::make('subject.name')->label('Subject'),
                TextColumn::make('platform')->badge(),
                TextColumn::make('scheduled_at')->dateTime('M d, Y H:i')->sortable(),
                TextColumn::make('status')->badge(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLiveClasses::route('/'),
            'create' => Pages\CreateLiveClass::route('/create'),
        ];
    }
}
