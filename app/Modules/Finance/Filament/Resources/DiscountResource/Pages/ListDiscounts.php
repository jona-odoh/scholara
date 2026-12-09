<?php

namespace App\Modules\Finance\Filament\Resources\DiscountResource\Pages;

use App\Modules\Finance\Filament\Resources\DiscountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDiscounts extends ListRecords
{
    protected static string $resource = DiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
