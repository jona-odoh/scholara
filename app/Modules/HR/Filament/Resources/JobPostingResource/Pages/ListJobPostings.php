<?php

namespace App\Modules\HR\Filament\Resources\JobPostingResource\Pages;

use App\Modules\HR\Filament\Resources\JobPostingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJobPostings extends ListRecords
{
    protected static string $resource = JobPostingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
