<?php

namespace App\Modules\Academics\Filament\Resources\TermResource\Pages;

use App\Modules\Academics\Filament\Resources\TermResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTerms extends ListRecords
{
    protected static string $resource = TermResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
