<?php

namespace App\Modules\Universal\Filament\Resources;

use App\Modules\Universal\Filament\Resources\IepGoalResource\Pages;
use App\Modules\Universal\Models\IepGoal;
use App\Modules\Universal\Services\SpecialNeedsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IepGoalResource extends Resource
{
    protected static ?string $model = IepGoal::class;

    protected static ?string $navigationLabel = 'IEP Goals';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string | UnitEnum | null $navigationGroup = 'Special Needs';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return IepPlanResource::shouldRegisterNavigation();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('plan.student.full_name')->label('Learner')->weight('bold'),
                TextColumn::make('goal_title')->searchable(),
                TextColumn::make('current_percentage')->label('Progress')->suffix('%')->sortable(),
                TextColumn::make('target_percentage')->label('Target')->suffix('%'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'achieved' => 'success',
                        'in_progress' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('updateProgress')
                    ->label('Update Progress')
                    ->icon(Heroicon::OutlinedArrowTrendingUp)
                    ->color('primary')
                    ->schema([
                        TextInput::make('current_percentage')
                            ->label('Progress % (0-100)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                    ])
                    ->action(function (IepGoal $record, array $data, SpecialNeedsService $service): void {
                        $service->updateGoalProgress((int) $record->getKey(), (int) $data['current_percentage'], auth()->user());

                        Notification::make()->title('IEP goal progress updated.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIepGoals::route('/'),
        ];
    }
}
