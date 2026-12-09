<?php

namespace App\Modules\HR\Filament\Resources\AppraisalResource\Pages;

use App\Modules\HR\Filament\Resources\AppraisalResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppraisal extends EditRecord
{
    protected static string $resource = AppraisalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
