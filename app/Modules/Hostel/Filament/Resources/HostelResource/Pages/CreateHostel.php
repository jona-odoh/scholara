<?php

namespace App\Modules\Hostel\Filament\Resources\HostelResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelResource;
use App\Modules\Hostel\Services\HostelService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHostel extends CreateRecord
{
    protected static string $resource = HostelResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HostelService::class)->createHostel($data);
    }
}
