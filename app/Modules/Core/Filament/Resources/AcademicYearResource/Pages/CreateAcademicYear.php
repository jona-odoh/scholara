<?php

namespace App\Modules\Core\Filament\Resources\AcademicYearResource\Pages;

use App\Modules\Core\Filament\Resources\AcademicYearResource;
use App\Modules\Core\Services\AcademicYearService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAcademicYear extends CreateRecord
{
    protected static string $resource = AcademicYearResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AcademicYearService::class)->create((int) $data['school_id'], $data);
    }
}
