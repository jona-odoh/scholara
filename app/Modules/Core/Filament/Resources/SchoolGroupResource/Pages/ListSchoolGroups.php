<?php

namespace App\Modules\Core\Filament\Resources\SchoolGroupResource\Pages;

use App\Modules\Core\Filament\Resources\SchoolGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchoolGroups extends ListRecords
{
    protected static string $resource = SchoolGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
