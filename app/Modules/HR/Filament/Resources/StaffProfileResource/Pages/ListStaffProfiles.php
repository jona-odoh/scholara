<?php

namespace App\Modules\HR\Filament\Resources\StaffProfileResource\Pages;

use App\Modules\HR\Filament\Resources\StaffProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStaffProfiles extends ListRecords
{
    protected static string $resource = StaffProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
