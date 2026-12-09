<?php

namespace App\Modules\Universal\Filament\Resources\QuranProgressResource\Pages;

use App\Modules\Universal\Filament\Resources\QuranProgressResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuranProgress extends ListRecords
{
    protected static string $resource = QuranProgressResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
