<?php

namespace App\Modules\Hostel\Filament\Resources\HostelAllocationResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelAllocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelAllocations extends ListRecords
{
    protected static string $resource = HostelAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
