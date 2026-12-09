<?php

namespace App\Modules\Communication\Filament\Resources\MessageResource\Pages;

use App\Modules\Communication\Filament\Resources\MessageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMessages extends ListRecords
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Compose'),
        ];
    }
}
