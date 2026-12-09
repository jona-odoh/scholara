<?php

namespace App\Modules\Library\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Library\Filament\Resources\BookResource\Pages;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Services\LibraryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string | UnitEnum | null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Book Details')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('author')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('isbn')
                            ->label('ISBN')
                            ->maxLength(64),
                        Select::make('category')
                            ->options([
                                'Textbook' => 'Textbook',
                                'Novel' => 'Novel',
                                'Reference' => 'Reference',
                                'Past Questions' => 'Past Questions',
                            ])
                            ->default('Textbook')
                            ->required(),
                        TextInput::make('publisher')
                            ->maxLength(255),
                        TextInput::make('year')
                            ->numeric()
                            ->minValue(1900)
                            ->maxValue(2100),
                        TextInput::make('copies_total')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        TextInput::make('copies_available')
                            ->numeric()
                            ->minValue(0)
                            ->default(1)
                            ->required(),
                        TextInput::make('shelf_location')
                            ->maxLength(64)
                            ->placeholder('e.g. A-12'),
                        FileUpload::make('cover_image')
                            ->image()
                            ->directory('book-covers'),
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
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('author')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('copies_available')
                    ->label('Available')
                    ->numeric()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('copies_total')
                    ->label('Total')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('shelf_location')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options([
                        'Textbook' => 'Textbook',
                        'Novel' => 'Novel',
                        'Reference' => 'Reference',
                        'Past Questions' => 'Past Questions',
                    ]),
            ])
            ->recordActions([
                Action::make('borrow')
                    ->label('Borrow')
                    ->icon(Heroicon::OutlinedArrowUpRight)
                    ->color('primary')
                    ->visible(fn (Book $record): bool => $record->copies_available > 0)
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()
                                ->where('status', 'active')
                                ->orderBy('first_name')
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])
                                ->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Book $record, array $data, LibraryService $service): void {
                        $service->borrowBook((int) $record->getKey(), (int) $data['student_id']);

                        Notification::make()
                            ->title("Issued '{$record->title}' successfully.")
                            ->success()
                            ->send();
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
            'index' => Pages\ListBooks::route('/'),
            'create' => Pages\CreateBook::route('/create'),
            'edit' => Pages\EditBook::route('/{record}/edit'),
        ];
    }
}
