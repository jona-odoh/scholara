<?php

namespace App\Modules\Timetable\Filament\Resources\TimetableSlotResource\Pages;

use App\Modules\Timetable\Filament\Resources\TimetableSlotResource;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTimetableSlot extends EditRecord
{
    protected static string $resource = TimetableSlotResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var TimetableSlot $record */
        return app(TimetableService::class)->updateSlot($record, $data);
    }
}
