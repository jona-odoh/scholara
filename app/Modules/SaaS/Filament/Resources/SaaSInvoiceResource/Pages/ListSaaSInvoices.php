<?php

namespace App\Modules\SaaS\Filament\Resources\SaaSInvoiceResource\Pages;

use App\Modules\SaaS\Filament\Resources\SaaSInvoiceResource;
use Filament\Resources\Pages\ListRecords;

class ListSaaSInvoices extends ListRecords
{
    protected static string $resource = SaaSInvoiceResource::class;
}
