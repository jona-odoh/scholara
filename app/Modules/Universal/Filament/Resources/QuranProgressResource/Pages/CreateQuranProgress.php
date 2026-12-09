<?php

namespace App\Modules\Universal\Filament\Resources\QuranProgressResource\Pages;

use App\Modules\Universal\Filament\Resources\QuranProgressResource;
use App\Modules\Universal\Services\IslamicService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateQuranProgress extends CreateRecord
{
    protected static string $resource = QuranProgressResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(IslamicService::class)->recordQuranProgress($data);
    }
}
