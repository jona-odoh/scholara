<?php

namespace App\Modules\Admission\Filament\Resources\ParentResource\Pages;

use App\Modules\Admission\Filament\Resources\ParentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewParent extends ViewRecord
{
    protected static string $resource = ParentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
