<?php

namespace App\Modules\Parity\Filament\Resources;

use App\Modules\Parity\Filament\Resources\GuardianFeedbackResource\Pages;
use App\Modules\Parity\Models\GuardianFeedback;
use App\Modules\Parity\Services\GuardianFeedbackService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GuardianFeedbackResource extends Resource
{
    protected static ?string $model = GuardianFeedback::class;

    protected static ?string $navigationLabel = 'Feedback';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string | UnitEnum | null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Guardian Feedback')
                    ->schema([
                        TextInput::make('subject')->required()->columnSpanFull(),
                        Textarea::make('message')->required()->columnSpanFull()->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guardian.name')->label('Guardian')->searchable()->weight('bold'),
                TextColumn::make('subject')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'replied' ? 'success' : 'warning'),
                TextColumn::make('created_at')->since(),
            ])
            ->recordActions([
                Action::make('reply')
                    ->label('Reply')
                    ->color('primary')
                    ->schema([Textarea::make('admin_reply')->required()->rows(3)])
                    ->action(function (GuardianFeedback $record, array $data, GuardianFeedbackService $service): void {
                        $service->reply((int) $record->getKey(), (string) $data['admin_reply']);
                        Notification::make()->title('Reply saved.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuardianFeedbacks::route('/'),
            'create' => Pages\CreateGuardianFeedback::route('/create'),
        ];
    }
}
