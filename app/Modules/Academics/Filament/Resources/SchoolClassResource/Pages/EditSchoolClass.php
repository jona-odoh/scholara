<?php

namespace App\Modules\Academics\Filament\Resources\SchoolClassResource\Pages;

use App\Modules\Academics\Filament\Resources\SchoolClassResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSchoolClass extends EditRecord
{
    protected static string $resource = SchoolClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
