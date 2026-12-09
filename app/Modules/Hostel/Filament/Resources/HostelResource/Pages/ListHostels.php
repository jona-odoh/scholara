<?php

namespace App\Modules\Hostel\Filament\Resources\HostelResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostels extends ListRecords
{
    protected static string $resource = HostelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
