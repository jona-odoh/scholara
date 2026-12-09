<?php

namespace App\Modules\Admission\Filament\Resources\StudentResource\Pages;

use App\Modules\Admission\Filament\Resources\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;
}
