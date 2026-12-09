<?php

namespace App\Modules\ELearning\Filament\Resources\AssignmentResource\Pages;

use App\Modules\ELearning\Filament\Resources\AssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssignment extends EditRecord
{
    protected static string $resource = AssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
