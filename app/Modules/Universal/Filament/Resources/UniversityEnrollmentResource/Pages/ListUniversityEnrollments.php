<?php

namespace App\Modules\Universal\Filament\Resources\UniversityEnrollmentResource\Pages;

use App\Modules\Universal\Filament\Resources\UniversityEnrollmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUniversityEnrollments extends ListRecords
{
    protected static string $resource = UniversityEnrollmentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
