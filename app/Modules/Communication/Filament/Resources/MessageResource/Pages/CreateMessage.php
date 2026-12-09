<?php

namespace App\Modules\Communication\Filament\Resources\MessageResource\Pages;

use App\Modules\Communication\Filament\Resources\MessageResource;
use App\Modules\Core\Support\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateMessage extends CreateRecord
{
    protected static string $resource = MessageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sender_id'] = Auth::id();
        $data['school_id'] = app(TenantContext::class)->getSchoolId() ?? Auth::user()?->school_id;

        return $data;
    }
}
