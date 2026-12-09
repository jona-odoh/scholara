<?php

namespace App\Modules\Communication\Filament\Resources;

use App\Modules\Communication\Filament\Resources\MessageResource\Pages;
use App\Modules\Communication\Models\Message;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static ?string $navigationLabel = 'Inbox';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string | UnitEnum | null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Compose Message')
                    ->schema([
                        Select::make('receiver_id')
                            ->label('To')
                            ->relationship('receiver', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('subject')
                            ->maxLength(200),
                        Textarea::make('body')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sender.name')
                    ->label('Sender')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('receiver.name')
                    ->label('Receiver')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subject')
                    ->searchable()
                    ->placeholder('(No subject)')
                    ->limit(40),
                IconColumn::make('is_read')
                    ->label('Read')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_read')->label('Read Status'),
            ])
            ->recordActions([
                Action::make('reply')
                    ->label('Reply')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('primary')
                    ->form([
                        Textarea::make('body')
                            ->label('Reply Message')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Message $record, array $data): void {
                        /** @var User $sender */
                        $sender = Auth::user();
                        app(CommunicationService::class)->replyToMessage($record, $sender, (string) $data['body']);

                        Notification::make()->title('Reply sent.')->success()->send();
                    }),
                Action::make('markRead')
                    ->label('Mark Read')
                    ->icon(Heroicon::OutlinedEnvelopeOpen)
                    ->color('success')
                    ->hidden(fn (Message $record): bool => $record->is_read)
                    ->action(function (Message $record): void {
                        app(CommunicationService::class)->markMessageRead($record);

                        Notification::make()->title('Message marked as read.')->success()->send();
                    }),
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
            'index' => Pages\ListMessages::route('/'),
            'create' => Pages\CreateMessage::route('/create'),
        ];
    }
}
