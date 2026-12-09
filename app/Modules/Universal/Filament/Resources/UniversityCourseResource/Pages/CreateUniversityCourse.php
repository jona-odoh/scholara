<?php

namespace App\Modules\Universal\Filament\Resources\UniversityCourseResource\Pages;

use App\Modules\Universal\Filament\Resources\UniversityCourseResource;
use App\Modules\Universal\Services\UniversityService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUniversityCourse extends CreateRecord
{
    protected static string $resource = UniversityCourseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(UniversityService::class)->createCourse($data);
    }
}
