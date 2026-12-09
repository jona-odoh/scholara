<?php

namespace App\Modules\Exams\Filament\Resources\ResultPinResource\Pages;

use App\Modules\Academics\Models\Term;
use App\Modules\Exams\Filament\Resources\ResultPinResource;
use App\Modules\Exams\Services\ResultService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListResultPins extends ListRecords
{
    protected static string $resource = ResultPinResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generatePins')
                ->label('Generate Pins')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->form([
                    Select::make('term_id')
                        ->label('Term')
                        ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                        ->required(),
                    TextInput::make('count')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(500)
                        ->default(100)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $pins = app(ResultService::class)->generatePins(
                        termId: (int) $data['term_id'],
                        count: (int) $data['count'],
                    );

                    Notification::make()
                        ->title("Generated {$pins->count()} result checker PIN(s).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
