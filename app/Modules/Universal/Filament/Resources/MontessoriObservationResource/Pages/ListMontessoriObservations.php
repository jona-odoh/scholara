<?php

namespace App\Modules\Universal\Filament\Resources\MontessoriObservationResource\Pages;

use App\Modules\Universal\Filament\Resources\MontessoriObservationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMontessoriObservations extends ListRecords
{
    protected static string $resource = MontessoriObservationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
