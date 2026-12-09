<?php

namespace App\Modules\ELearning\Filament\Resources\AssignmentResource\Pages;

use App\Modules\ELearning\Filament\Resources\AssignmentResource;
use App\Modules\ELearning\Services\ELearningService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ELearningService::class)->createAssignment($data);
    }
}
