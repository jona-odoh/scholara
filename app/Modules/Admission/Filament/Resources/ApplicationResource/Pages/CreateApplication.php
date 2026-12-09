<?php

namespace App\Modules\Admission\Filament\Resources\ApplicationResource\Pages;

use App\Modules\Admission\Filament\Resources\ApplicationResource;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateApplication extends CreateRecord
{
    protected static string $resource = ApplicationResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AdmissionService::class)->submitApplication($data);
    }
}
