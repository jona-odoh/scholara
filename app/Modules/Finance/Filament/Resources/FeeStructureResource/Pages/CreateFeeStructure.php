<?php

namespace App\Modules\Finance\Filament\Resources\FeeStructureResource\Pages;

use App\Modules\Finance\Filament\Resources\FeeStructureResource;
use App\Modules\Finance\Services\FeeService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFeeStructure extends CreateRecord
{
    protected static string $resource = FeeStructureResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(FeeService::class)->createFeeStructure($data);
    }
}
