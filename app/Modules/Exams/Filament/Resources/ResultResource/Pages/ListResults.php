<?php

namespace App\Modules\Exams\Filament\Resources\ResultResource\Pages;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Filament\Resources\ResultResource;
use App\Modules\Exams\Services\ResultService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListResults extends ListRecords
{
    protected static string $resource = ResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calculateResults')
                ->label('Calculate Results')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('info')
                ->form([
                    Select::make('class_id')
                        ->label('Class')
                        ->options(fn (): array => SchoolClass::query()
                            ->get()
                            ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                            ->all())
                        ->required(),
                    Select::make('term_id')
                        ->label('Term')
                        ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $count = app(ResultService::class)->calculateClassResults(
                        classId: (int) $data['class_id'],
                        termId: (int) $data['term_id'],
                    );

                    Notification::make()
                        ->title("Calculated results for {$count} student(s).")
                        ->success()
                        ->send();
                }),
            Action::make('publishResults')
                ->label('Publish Results')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->form([
                    Select::make('class_id')
                        ->label('Class')
                        ->options(fn (): array => SchoolClass::query()
                            ->get()
                            ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                            ->all())
                        ->required(),
                    Select::make('term_id')
                        ->label('Term')
                        ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var User $publisher */
                    $publisher = Auth::user();
                    $count = app(ResultService::class)->publishResults(
                        classId: (int) $data['class_id'],
                        termId: (int) $data['term_id'],
                        publisher: $publisher,
                    );

                    Notification::make()
                        ->title("Published {$count} result row(s) and locked scores.")
                        ->success()
                        ->send();
                }),
            Action::make('unpublishResults')
                ->label('Unpublish')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('danger')
                ->form([
                    Select::make('class_id')
                        ->label('Class')
                        ->options(fn (): array => SchoolClass::query()
                            ->get()
                            ->mapWithKeys(fn (SchoolClass $c): array => [$c->id => $c->display_name])
                            ->all())
                        ->required(),
                    Select::make('term_id')
                        ->label('Term')
                        ->options(fn (): array => Term::query()->pluck('name', 'id')->all())
                        ->required(),
                    Textarea::make('reason')
                        ->label('Reason for Unpublishing')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    /** @var User $actor */
                    $actor = Auth::user();
                    $count = app(ResultService::class)->unpublishResults(
                        classId: (int) $data['class_id'],
                        termId: (int) $data['term_id'],
                        reason: (string) $data['reason'],
                        actor: $actor,
                    );

                    Notification::make()
                        ->title("Unpublished {$count} result row(s).")
                        ->warning()
                        ->send();
                }),
        ];
    }
}
