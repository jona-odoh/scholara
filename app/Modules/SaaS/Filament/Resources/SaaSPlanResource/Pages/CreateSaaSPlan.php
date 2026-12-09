<?php

namespace App\Modules\SaaS\Filament\Resources\SaaSPlanResource\Pages;

use App\Modules\SaaS\Filament\Resources\SaaSPlanResource;
use App\Modules\SaaS\Services\SaaSService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSaaSPlan extends CreateRecord
{
    protected static string $resource = SaaSPlanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SaaSService::class)->createPlan($data);
    }
}
