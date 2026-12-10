<?php

namespace App\Modules\Parity\Filament\Resources\ActivityLogResource\Pages;

use App\Modules\Parity\Filament\Resources\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
