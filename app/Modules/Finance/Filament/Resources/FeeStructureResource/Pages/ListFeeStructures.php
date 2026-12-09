<?php

namespace App\Modules\Finance\Filament\Resources\FeeStructureResource\Pages;

use App\Modules\Finance\Filament\Resources\FeeStructureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeeStructures extends ListRecords
{
    protected static string $resource = FeeStructureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
