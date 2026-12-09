<?php

namespace App\Modules\Universal\Filament\Resources\IepPlanResource\Pages;

use App\Modules\Universal\Filament\Resources\IepPlanResource;
use App\Modules\Universal\Services\SpecialNeedsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateIepPlan extends CreateRecord
{
    protected static string $resource = IepPlanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SpecialNeedsService::class)->createIEP($data);
    }
}
