<?php

namespace App\Modules\Transport\Filament\Resources\BusRouteResource\Pages;

use App\Modules\Transport\Filament\Resources\BusRouteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBusRoutes extends ListRecords
{
    protected static string $resource = BusRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
