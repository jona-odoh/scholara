<?php

namespace App\Modules\Communication\Filament\Resources\MeetingResource\Pages;

use App\Modules\Communication\Filament\Resources\MeetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMeetings extends ListRecords
{
    protected static string $resource = MeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
