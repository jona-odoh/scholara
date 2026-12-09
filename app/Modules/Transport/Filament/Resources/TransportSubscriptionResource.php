<?php

namespace App\Modules\Transport\Filament\Resources;

use App\Modules\Admission\Models\Student;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Transport\Filament\Resources\TransportSubscriptionResource\Pages;
use App\Modules\Transport\Models\BusRoute;
use App\Modules\Transport\Models\TransportSubscription;
use App\Modules\Transport\Services\TransportService;
use BackedEnum;
use Filament\Actions\Action;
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

class TransportSubscriptionResource extends Resource
{
    protected static ?string $model = TransportSubscription::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string | UnitEnum | null $navigationGroup = 'Transport';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transport Subscription')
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
                        Select::make('bus_route_id')
                            ->label('Bus Route')
                            ->relationship('busRoute', 'route_name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        TextInput::make('pickup_point')
                            ->label('Pickup Point Name')
                            ->helperText('Must match a pickup point name on the selected route.')
                            ->datalist(function ($get): array {
                                $routeId = $get('bus_route_id');
                                if (! $routeId) {
                                    return [];
                                }
                                $route = BusRoute::query()->find($routeId);

                                return collect($route?->pickup_points ?? [])->pluck('name')->filter()->all();
                            })
                            ->required(),
                        Select::make('term_id')
                            ->relationship('term', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student')
                    ->searchable(['first_name', 'last_name'])
                    ->weight('bold'),
                TextColumn::make('busRoute.route_name')
                    ->label('Route')
                    ->sortable(),
                TextColumn::make('pickup_point')
                    ->searchable(),
                TextColumn::make('term.name')
                    ->label('Term')
                    ->sortable(),
                TextColumn::make('fee_kobo')
                    ->label('Fee')
                    ->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('bus_route_id')
                    ->label('Route')
                    ->relationship('busRoute', 'route_name'),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (TransportSubscription $record): bool => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(function (TransportSubscription $record, TransportService $service): void {
                        $service->cancelSubscription((int) $record->getKey());

                        Notification::make()
                            ->title('Transport subscription cancelled.')
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransportSubscriptions::route('/'),
            'create' => Pages\CreateTransportSubscription::route('/create'),
        ];
    }
}
