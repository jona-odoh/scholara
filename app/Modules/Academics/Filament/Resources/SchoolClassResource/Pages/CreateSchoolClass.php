<?php

namespace App\Modules\Academics\Filament\Resources\SchoolClassResource\Pages;

use App\Modules\Academics\Filament\Resources\SchoolClassResource;
use App\Modules\Academics\Services\AcademicsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchoolClass extends CreateRecord
{
    protected static string $resource = SchoolClassResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AcademicsService::class)->createClass($data);
    }
}
