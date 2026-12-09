<?php

namespace App\Modules\AI\Filament\Widgets;

use App\Modules\AI\Models\AiInsight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestAiInsightsWidget extends TableWidget
{
    protected static ?int $sort = 6;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest High & Critical AI Insights')
            ->query(
                AiInsight::query()
                    ->whereIn('severity', ['high', 'critical'])
                    ->where('is_actioned', false)
                    ->latest('generated_at')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('title')
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'critical' ? 'danger' : 'warning'),
                TextColumn::make('confidence_score')
                    ->label('Confidence')
                    ->formatStateUsing(fn (float $state): string => round($state * 100).'%'),
                TextColumn::make('generated_at')
                    ->since(),
            ])
            ->paginated(false);
    }
}
