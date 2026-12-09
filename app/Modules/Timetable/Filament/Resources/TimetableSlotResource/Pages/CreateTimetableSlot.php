<?php

namespace App\Modules\Timetable\Filament\Resources\TimetableSlotResource\Pages;

use App\Modules\Timetable\Filament\Resources\TimetableSlotResource;
use App\Modules\Timetable\Services\TimetableService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTimetableSlot extends CreateRecord
{
    protected static string $resource = TimetableSlotResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(TimetableService::class)->createSlot($data);
    }
}
