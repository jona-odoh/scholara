<?php

namespace App\Modules\Finance\Filament\Resources\ExpenseResource\Pages;

use App\Modules\Finance\Filament\Resources\ExpenseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
