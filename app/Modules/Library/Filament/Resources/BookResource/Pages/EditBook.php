<?php

namespace App\Modules\Library\Filament\Resources\BookResource\Pages;

use App\Modules\Library\Filament\Resources\BookResource;
use Filament\Resources\Pages\EditRecord;

class EditBook extends EditRecord
{
    protected static string $resource = BookResource::class;
}
