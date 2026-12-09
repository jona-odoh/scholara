<?php

namespace App\Modules\SaaS\Filament\Resources\ComplaintResource\Pages;

use App\Modules\SaaS\Filament\Resources\ComplaintResource;
use App\Modules\SaaS\Services\FrontOfficeService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateComplaint extends CreateRecord
{
    protected static string $resource = ComplaintResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(FrontOfficeService::class)->createComplaint($data);
    }
}
