<?php

namespace App\Modules\Finance\Filament\Resources\InvoiceResource\Pages;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Finance\Filament\Resources\InvoiceResource;
use App\Modules\Finance\Services\FeeService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateInvoicesForClass')
                ->label('Generate Invoices For Class')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('primary')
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
                    $count = app(FeeService::class)->generateInvoicesForClass(
                        classId: (int) $data['class_id'],
                        termId: (int) $data['term_id'],
                    );

                    Notification::make()
                        ->title("Processed invoices for {$count} student(s).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
