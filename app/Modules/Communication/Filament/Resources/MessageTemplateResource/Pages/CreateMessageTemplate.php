<?php

namespace App\Modules\Communication\Filament\Resources\MessageTemplateResource\Pages;

use App\Modules\Communication\Filament\Resources\MessageTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMessageTemplate extends CreateRecord
{
    protected static string $resource = MessageTemplateResource::class;
}
