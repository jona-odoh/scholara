<?php

namespace App\Modules\Core\Filament\Resources\SchoolResource\Pages;

use App\Modules\Core\Filament\Resources\SchoolResource;
use App\Modules\Core\Services\SchoolService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchool extends CreateRecord
{
    protected static string $resource = SchoolResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(SchoolService::class)->create($data);
    }
}
