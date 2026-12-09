<?php

namespace App\Modules\Academics\Filament\Resources\SubjectResource\Pages;

use App\Modules\Academics\Filament\Resources\SubjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubject extends EditRecord
{
    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
