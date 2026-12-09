<?php

namespace App\Modules\SaaS\Filament\Resources;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Services\FeeService;
use App\Modules\SaaS\Filament\Resources\ScratchCardResource\Pages;
use App\Modules\SaaS\Models\ScratchCard;
use App\Modules\SaaS\Services\ScratchCardService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ScratchCardResource extends Resource
{
    protected static ?string $model = ScratchCard::class;

    protected static ?string $navigationLabel = 'Scratch Cards';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('batch_no')->searchable()->sortable(),
                TextColumn::make('serial_no')->searchable(),
                TextColumn::make('masked_pin')->label('PIN (Masked)')->fontFamily('mono'),
                TextColumn::make('value_kobo')->label('Value')->formatStateUsing(fn (int $state): string => FeeService::formatKobo($state)),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'unused' => 'success',
                        'active' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('expires_at')->date(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['unused' => 'Unused', 'active' => 'Active', 'depleted' => 'Depleted']),
            ])
            ->headerActions([
                Action::make('generateBatch')
                    ->label('Generate Batch')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('primary')
                    ->schema([
                        TextInput::make('quantity')->numeric()->minValue(1)->maxValue(1000)->default(50)->required(),
                        TextInput::make('value_kobo')->label('Card Value (Kobo)')->numeric()->minValue(100)->default(200000)->helperText('e.g. 200000 = ₦2,000.00')->required(),
                    ])
                    ->action(function (array $data, ScratchCardService $service, TenantContext $tenantContext): void {
                        $schoolId = (int) ($tenantContext->getSchoolId() ?? auth()->user()?->school_id);
                        $batch = $service->generateBatch($schoolId, (int) $data['quantity'], (int) $data['value_kobo']);

                        Notification::make()->title("Generated batch {$batch->batch_no} ({$batch->quantity} cards).")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScratchCards::route('/'),
        ];
    }
}
