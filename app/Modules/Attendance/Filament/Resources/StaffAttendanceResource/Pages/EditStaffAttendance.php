<?php

namespace App\Modules\Attendance\Filament\Resources\StaffAttendanceResource\Pages;

use App\Modules\Attendance\Filament\Resources\StaffAttendanceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaffAttendance extends EditRecord
{
    protected static string $resource = StaffAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
