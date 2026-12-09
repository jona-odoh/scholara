<?php

namespace App\Modules\Hostel\Filament\Resources\HostelRoomResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelRoomResource;
use App\Modules\Hostel\Services\HostelService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHostelRoom extends CreateRecord
{
    protected static string $resource = HostelRoomResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HostelService::class)->createRoom($data);
    }
}
