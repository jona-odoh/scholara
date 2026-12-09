<?php

namespace App\Modules\Communication\Filament\Resources\AnnouncementResource\Pages;

use App\Modules\Communication\Filament\Resources\AnnouncementResource;
use App\Modules\Core\Support\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = Auth::id();
        $data['school_id'] = app(TenantContext::class)->getSchoolId() ?? Auth::user()?->school_id;

        return $data;
    }
}
