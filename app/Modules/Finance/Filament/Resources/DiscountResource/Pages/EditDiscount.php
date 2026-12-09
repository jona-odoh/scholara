<?php

namespace App\Modules\Finance\Filament\Resources\DiscountResource\Pages;

use App\Modules\Finance\Filament\Resources\DiscountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDiscount extends EditRecord
{
    protected static string $resource = DiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
