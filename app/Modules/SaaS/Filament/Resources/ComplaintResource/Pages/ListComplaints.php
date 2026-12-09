<?php

namespace App\Modules\SaaS\Filament\Resources\ComplaintResource\Pages;

use App\Modules\SaaS\Filament\Resources\ComplaintResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComplaints extends ListRecords
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
