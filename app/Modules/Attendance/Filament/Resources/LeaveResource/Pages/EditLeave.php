<?php

namespace App\Modules\Attendance\Filament\Resources\LeaveResource\Pages;

use App\Modules\Attendance\Filament\Resources\LeaveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLeave extends EditRecord
{
    protected static string $resource = LeaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
