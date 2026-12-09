<?php

namespace App\Modules\Academics\Filament\Resources\TimetableResource\Pages;

use App\Modules\Academics\Filament\Resources\TimetableResource;
use App\Modules\Academics\Services\AcademicsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTimetable extends CreateRecord
{
    protected static string $resource = TimetableResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AcademicsService::class)->createTimetableSlot($data);
    }
}
