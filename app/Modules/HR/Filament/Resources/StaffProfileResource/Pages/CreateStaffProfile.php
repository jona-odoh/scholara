<?php

namespace App\Modules\HR\Filament\Resources\StaffProfileResource\Pages;

use App\Modules\HR\Filament\Resources\StaffProfileResource;
use App\Modules\HR\Services\HRService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStaffProfile extends CreateRecord
{
    protected static string $resource = StaffProfileResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(HRService::class)->createStaffProfile((int) $data['user_id'], $data);
    }
}
