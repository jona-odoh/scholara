<?php

namespace App\Modules\HR\Filament\Resources\JobApplicationResource\Pages;

use App\Modules\HR\Filament\Resources\JobApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;
}
