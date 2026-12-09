<?php

namespace App\Modules\Hostel\Filament\Resources\HostelRoomResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelRoomResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelRooms extends ListRecords
{
    protected static string $resource = HostelRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
