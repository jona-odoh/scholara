<?php

namespace App\Modules\Transport\Filament\Resources\BusRouteResource\Pages;

use App\Modules\Transport\Filament\Resources\BusRouteResource;
use App\Modules\Transport\Services\TransportService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBusRoute extends CreateRecord
{
    protected static string $resource = BusRouteResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(TransportService::class)->createRoute($data);
    }
}
