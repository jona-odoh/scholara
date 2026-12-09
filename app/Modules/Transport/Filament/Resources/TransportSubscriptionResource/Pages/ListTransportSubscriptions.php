<?php

namespace App\Modules\Transport\Filament\Resources\TransportSubscriptionResource\Pages;

use App\Modules\Transport\Filament\Resources\TransportSubscriptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransportSubscriptions extends ListRecords
{
    protected static string $resource = TransportSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
