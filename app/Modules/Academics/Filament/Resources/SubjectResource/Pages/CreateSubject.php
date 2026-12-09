<?php

namespace App\Modules\Academics\Filament\Resources\SubjectResource\Pages;

use App\Modules\Academics\Filament\Resources\SubjectResource;
use App\Modules\Academics\Services\AcademicsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSubject extends CreateRecord
{
    protected static string $resource = SubjectResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AcademicsService::class)->createSubject($data);
    }
}
