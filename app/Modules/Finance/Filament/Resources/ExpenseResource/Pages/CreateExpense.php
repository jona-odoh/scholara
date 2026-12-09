<?php

namespace App\Modules\Finance\Filament\Resources\ExpenseResource\Pages;

use App\Modules\Finance\Filament\Resources\ExpenseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;
}
