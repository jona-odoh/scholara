<?php

namespace App\Modules\Academics\Filament\Resources\TimetableResource\Pages;

use App\Modules\Academics\Filament\Resources\TimetableResource;
use App\Modules\Academics\Models\Timetable;
use App\Modules\Academics\Services\AcademicsService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTimetable extends EditRecord
{
    protected static string $resource = TimetableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Timetable $record */
        return app(AcademicsService::class)->updateTimetableSlot($record, $data);
    }
}
