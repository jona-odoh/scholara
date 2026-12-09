<?php

namespace App\Modules\Timetable\Filament\Resources\TimetableSlotResource\Pages;

use App\Modules\Timetable\Filament\Resources\TimetableSlotResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTimetableSlots extends ListRecords
{
    protected static string $resource = TimetableSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
