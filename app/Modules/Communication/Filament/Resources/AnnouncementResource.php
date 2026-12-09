<?php

namespace App\Modules\Communication\Filament\Resources;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Communication\Filament\Resources\AnnouncementResource\Pages;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string | UnitEnum | null $navigationGroup = 'Communication';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Announcement Details')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('audience')
                            ->options([
                                'all' => 'All Users',
                                'teachers' => 'Teachers',
                                'parents' => 'Parents',
                                'students' => 'Students',
                                'specific_class' => 'Specific Class',
                            ])
                            ->default('all')
                            ->required(),
                        Select::make('class_id')
                            ->label('Target Class (if Specific Class)')
                            ->options(fn (): array => SchoolClass::query()
                                ->get()
                                ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                                ->all())
                            ->nullable(),
                        DateTimePicker::make('expires_at'),
                        Checkbox::make('is_sms')
                            ->label('Also send via SMS (Queued)'),
                        FileUpload::make('attachment_path')
                            ->directory('communication/announcements')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('audience')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString())
                    ->sortable(),
                IconColumn::make('is_pinned')
                    ->label('Pinned')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->placeholder('Draft')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('audience')
                    ->options([
                        'all' => 'All',
                        'teachers' => 'Teachers',
                        'parents' => 'Parents',
                        'students' => 'Students',
                        'specific_class' => 'Specific Class',
                    ]),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('success')
                    ->hidden(fn (Announcement $record): bool => $record->published_at !== null)
                    ->requiresConfirmation()
                    ->action(function (Announcement $record): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $count = app(CommunicationService::class)->sendAnnouncement($record, $actor);

                        Notification::make()
                            ->title("Announcement published to {$count} recipient(s).")
                            ->success()
                            ->send();
                    }),
                Action::make('togglePin')
                    ->label(fn (Announcement $record): string => $record->is_pinned ? 'Unpin' : 'Pin')
                    ->icon(Heroicon::OutlinedBookmark)
                    ->color('warning')
                    ->action(function (Announcement $record): void {
                        $record->update(['is_pinned' => ! $record->is_pinned]);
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
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
