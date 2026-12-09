<?php

namespace App\Modules\Universal\Filament\Resources\UniversityCourseResource\Pages;

use App\Modules\Universal\Filament\Resources\UniversityCourseResource;
use App\Modules\Universal\Services\UniversityService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUniversityCourses extends ListRecords
{
    protected static string $resource = UniversityCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
