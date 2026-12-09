<?php

namespace App\Modules\Communication\Filament\Resources\MeetingResource\Pages;

use App\Modules\Communication\Filament\Resources\MeetingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMeeting extends EditRecord
{
    protected static string $resource = MeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
