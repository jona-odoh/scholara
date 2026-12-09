<?php

namespace App\Modules\HR\Filament\Resources\AppraisalResource\Pages;

use App\Modules\HR\Filament\Resources\AppraisalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppraisals extends ListRecords
{
    protected static string $resource = AppraisalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
