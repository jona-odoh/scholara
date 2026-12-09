<?php

namespace App\Modules\SaaS\Filament\Resources\DisciplinaryRecordResource\Pages;

use App\Modules\SaaS\Filament\Resources\DisciplinaryRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDisciplinaryRecords extends ListRecords
{
    protected static string $resource = DisciplinaryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
