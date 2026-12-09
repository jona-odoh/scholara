<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\SaaS\Filament\Resources\VisitorResource\Pages;
use App\Modules\SaaS\Models\Visitor;
use App\Modules\SaaS\Services\FrontOfficeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VisitorResource extends Resource
{
    protected static ?string $model = Visitor::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string | UnitEnum | null $navigationGroup = 'Front Office';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Visitor Check-In')
                    ->schema([
                        TextInput::make('visitor_name')->required(),
                        TextInput::make('phone')->required(),
                        TextInput::make('purpose')->required(),
                        TextInput::make('whom_to_see')->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entry_pass_no')->badge(),
                TextColumn::make('visitor_name')->searchable()->weight('bold'),
                TextColumn::make('phone'),
                TextColumn::make('whom_to_see'),
                TextColumn::make('check_in')->dateTime('M d, H:i'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'checked_in' ? 'warning' : 'success'),
            ])
            ->recordActions([
                Action::make('checkOut')
                    ->label('Check Out')
                    ->color('success')
                    ->visible(fn (Visitor $record): bool => $record->status === 'checked_in')
                    ->action(function (Visitor $record, FrontOfficeService $service): void {
                        $service->checkOutVisitor((int) $record->getKey());
                        Notification::make()->title('Visitor checked out.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitors::route('/'),
            'create' => Pages\CreateVisitor::route('/create'),
        ];
    }
}
