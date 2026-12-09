<?php

namespace App\Modules\Communication\Filament\Resources\MeetingResource\Pages;

use App\Modules\Communication\Filament\Resources\MeetingResource;
use App\Modules\Communication\Services\CommunicationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMeeting extends CreateRecord
{
    protected static string $resource = MeetingResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CommunicationService::class)->createMeeting($data);
    }
}
