<?php

namespace App\Modules\HR\Filament\Resources\JobPostingResource\Pages;

use App\Modules\HR\Filament\Resources\JobPostingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJobPosting extends EditRecord
{
    protected static string $resource = JobPostingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
