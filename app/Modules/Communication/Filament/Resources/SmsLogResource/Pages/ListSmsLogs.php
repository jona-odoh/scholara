<?php

namespace App\Modules\Communication\Filament\Resources\SmsLogResource\Pages;

use App\Modules\Communication\Filament\Resources\SmsLogResource;
use Filament\Resources\Pages\ListRecords;

class ListSmsLogs extends ListRecords
{
    protected static string $resource = SmsLogResource::class;
}
