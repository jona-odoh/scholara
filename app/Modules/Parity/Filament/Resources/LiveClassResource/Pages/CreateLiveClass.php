<?php

namespace App\Modules\Parity\Filament\Resources\LiveClassResource\Pages;

use App\Modules\Parity\Filament\Resources\LiveClassResource;
use App\Modules\Parity\Services\LiveClassService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLiveClass extends CreateRecord
{
    protected static string $resource = LiveClassResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(LiveClassService::class)->createLiveClass($data);
    }
}
