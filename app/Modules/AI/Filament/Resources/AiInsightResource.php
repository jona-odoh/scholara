<?php

namespace App\Modules\AI\Filament\Resources;

use App\Modules\Academics\Models\Term;
use App\Modules\AI\Filament\Resources\AiInsightResource\Pages;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Services\AIService;
use App\Modules\Core\Support\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AiInsightResource extends Resource
{
    protected static ?string $model = AiInsight::class;

    protected static ?string $navigationLabel = 'AI Insights';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string | UnitEnum | null $navigationGroup = 'AI & Analytics';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('generated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (AiInsight $record): string => $record->description)
                    ->wrap(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state)))
                    ->color('info'),
                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('confidence_score')
                    ->label('Confidence')
                    ->formatStateUsing(fn (float $state): string => round($state * 100).'%')
                    ->sortable(),
                IconColumn::make('is_read')
                    ->label('Read')
                    ->boolean(),
                IconColumn::make('is_actioned')
                    ->label('Actioned')
                    ->boolean(),
                TextColumn::make('generated_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'at_risk_student' => 'At-Risk Student',
                        'fee_default_risk' => 'Fee Default Risk',
                        'attendance_drop' => 'Attendance Drop',
                        'performance_alert' => 'Performance Alert',
                        'intervention_suggestion' => 'Intervention Suggestion',
                    ]),
                SelectFilter::make('severity')
                    ->options([
                        'critical' => 'Critical',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ]),
                TernaryFilter::make('is_actioned')
                    ->label('Actioned'),
            ])
            ->headerActions([
                Action::make('runDetection')
                    ->label('Run AI Detection')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (AIService $service, TenantContext $tenantContext): void {
                        $schoolId = (int) ($tenantContext->getSchoolId() ?? auth()->user()?->school_id);
                        $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id')
                            ?? Term::query()->forSchool($schoolId)->value('id');

                        if (! $termId) {
                            Notification::make()
                                ->title('No active term found for AI detection.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $created = $service->detectAtRiskStudents($schoolId, (int) $termId);

                        Notification::make()
                            ->title("AI Detection complete: {$created->count()} new insight(s) generated.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('markActioned')
                    ->label('Mark Actioned')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (AiInsight $record): bool => ! $record->is_actioned)
                    ->schema([
                        Textarea::make('action_taken')
                            ->label('Action Taken')
                            ->required()
                            ->rows(3)
                            ->placeholder('e.g. Scheduled parent conference and assigned remedial Math lesson.'),
                    ])
                    ->action(function (AiInsight $record, array $data, AIService $service): void {
                        $service->markInsightActioned($record, (string) $data['action_taken']);

                        Notification::make()
                            ->title('Insight marked as actioned.')
                            ->success()
                            ->send();
                    }),
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (AiInsight $record): bool => ! $record->is_actioned)
                    ->requiresConfirmation()
                    ->action(function (AiInsight $record, AIService $service): void {
                        $service->dismissInsight($record);

                        Notification::make()
                            ->title('Insight dismissed.')
                            ->info()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiInsights::route('/'),
        ];
    }
}
