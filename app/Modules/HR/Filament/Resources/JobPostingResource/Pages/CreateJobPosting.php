<?php

namespace App\Modules\HR\Filament\Resources\JobPostingResource\Pages;

use App\Modules\Core\Support\TenantContext;
use App\Modules\HR\Filament\Resources\JobPostingResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateJobPosting extends CreateRecord
{
    protected static string $resource = JobPostingResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();
        $data['school_id'] = app(TenantContext::class)->getSchoolId() ?? Auth::user()?->school_id;

        return $data;
    }
}
