<?php

namespace App\Modules\Finance\Filament\Resources\PaymentResource\Pages;

use App\Modules\Finance\Filament\Resources\PaymentResource;
use Filament\Resources\Pages\ListRecords;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;
}
