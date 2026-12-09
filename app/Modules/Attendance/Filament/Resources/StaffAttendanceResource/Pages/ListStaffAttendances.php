<?php

namespace App\Modules\Attendance\Filament\Resources\StaffAttendanceResource\Pages;

use App\Modules\Attendance\Filament\Resources\StaffAttendanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStaffAttendances extends ListRecords
{
    protected static string $resource = StaffAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
