<?php

namespace App\Modules\Finance\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Finance\Filament\Resources\DiscountResource\Pages;
use App\Modules\Finance\Models\Discount;
use App\Modules\Finance\Services\FeeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DiscountResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTag;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Discount Definition')
                    ->schema([
                        Select::make('school_id')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('Sibling 10%, Staff Child 50%'),
                        Select::make('type')
                            ->options([
                                'percentage' => 'Percentage (0-100)',
                                'fixed' => 'Fixed Amount (Kobo)',
                            ])
                            ->required(),
                        TextInput::make('value')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required(),
                        Select::make('applies_to')
                            ->options([
                                'all' => 'All Fee Items',
                                'tuition_only' => 'Tuition Only',
                            ])
                            ->default('all')
                            ->required(),
                        Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('value')
                    ->formatStateUsing(fn (Discount $record): string => $record->type === 'percentage'
                        ? "{$record->value}%"
                        : FeeService::formatKobo((int) $record->value)),
                TextColumn::make('applies_to')
                    ->label('Applies To')
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('_', ' ')->title()->toString()),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('assignToStudent')
                    ->label('Assign To Student')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('primary')
                    ->form([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn (): array => Student::query()
                                ->orderBy('last_name')
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->admission_no})"])
                                ->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Discount $record, array $data): void {
                        app(FeeService::class)->assignDiscountToStudent(
                            studentId: (int) $data['student_id'],
                            discountId: $record->getKey(),
                        );

                        Notification::make()
                            ->title('Discount assigned to student.')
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
            'index' => Pages\ListDiscounts::route('/'),
            'create' => Pages\CreateDiscount::route('/create'),
            'edit' => Pages\EditDiscount::route('/{record}/edit'),
        ];
    }
}
