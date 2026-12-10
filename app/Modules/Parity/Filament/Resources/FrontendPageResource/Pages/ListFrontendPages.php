<?php

namespace App\Modules\Parity\Filament\Resources\FrontendPageResource\Pages;

use App\Modules\Parity\Filament\Resources\FrontendPageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFrontendPages extends ListRecords
{
    protected static string $resource = FrontendPageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
