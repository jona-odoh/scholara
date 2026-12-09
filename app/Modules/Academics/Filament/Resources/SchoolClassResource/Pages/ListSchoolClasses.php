<?php

namespace App\Modules\Academics\Filament\Resources\SchoolClassResource\Pages;

use App\Modules\Academics\Filament\Resources\SchoolClassResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchoolClasses extends ListRecords
{
    protected static string $resource = SchoolClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
