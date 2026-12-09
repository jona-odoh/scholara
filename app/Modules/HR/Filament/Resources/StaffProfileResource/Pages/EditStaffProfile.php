<?php

namespace App\Modules\HR\Filament\Resources\StaffProfileResource\Pages;

use App\Modules\HR\Filament\Resources\StaffProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaffProfile extends EditRecord
{
    protected static string $resource = StaffProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
