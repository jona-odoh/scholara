<?php

namespace App\Modules\Admission\Filament\Resources\ApplicationResource\Pages;

use App\Modules\Admission\Filament\Resources\ApplicationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewApplication extends ViewRecord
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
