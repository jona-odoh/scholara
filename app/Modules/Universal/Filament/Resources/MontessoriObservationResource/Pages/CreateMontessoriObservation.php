<?php

namespace App\Modules\Universal\Filament\Resources\MontessoriObservationResource\Pages;

use App\Modules\Universal\Filament\Resources\MontessoriObservationResource;
use App\Modules\Universal\Services\MontessoriService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMontessoriObservation extends CreateRecord
{
    protected static string $resource = MontessoriObservationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(MontessoriService::class)->recordObservation($data);
    }
}
