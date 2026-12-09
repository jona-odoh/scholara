<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\SaaS\Filament\Resources\SaaSSubscriptionResource\Pages;
use App\Modules\SaaS\Models\SaaSSubscription;
use App\Modules\SaaS\Services\SaaSService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SaaSSubscriptionResource extends Resource
{
    protected static ?string $model = SaaSSubscription::class;

    protected static ?string $navigationLabel = 'Subscriptions';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string | UnitEnum | null $navigationGroup = 'SaaS Platform';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('school.name')->label('School')->searchable()->weight('bold'),
                TextColumn::make('plan.name')->label('Plan')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'trialing' => 'info',
                        'past_due' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('ends_at')->date()->sortable(),
            ])
            ->recordActions([
                Action::make('renew')
                    ->label('Renew')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (SaaSSubscription $record, SaaSService $service): void {
                        $inv = $service->renewSubscription((int) $record->school_id);
                        Notification::make()->title("Renewal invoice {$inv->invoice_no} generated.")->success()->send();
                    }),
                Action::make('extend30')
                    ->label('Extend +30d')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->action(function (SaaSSubscription $record): void {
                        $record->update(['ends_at' => $record->ends_at->addDays(30), 'status' => 'active']);
                        Notification::make()->title('Subscription extended by 30 days.')->success()->send();
                    }),
                Action::make('expire')
                    ->label('Expire')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (SaaSSubscription $record): void {
                        $record->update(['status' => 'expired']);
                        Notification::make()->title('Subscription marked expired.')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSaaSSubscriptions::route('/'),
        ];
    }
}
