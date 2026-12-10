<?php

namespace App\Modules\Parity\Filament\Resources\GuardianFeedbackResource\Pages;

use App\Modules\Parity\Filament\Resources\GuardianFeedbackResource;
use App\Modules\Parity\Services\GuardianFeedbackService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGuardianFeedback extends CreateRecord
{
    protected static string $resource = GuardianFeedbackResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(GuardianFeedbackService::class)->submit($data);
    }
}
