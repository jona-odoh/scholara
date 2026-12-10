<?php

namespace App\Modules\Parity\Filament\Resources\EventResource\Pages;

use App\Modules\Parity\Filament\Resources\EventResource;
use App\Modules\Parity\Services\EventService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(EventService::class)->createEvent($data);
    }
}
