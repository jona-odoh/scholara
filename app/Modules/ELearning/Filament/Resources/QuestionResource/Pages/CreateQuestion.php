<?php

namespace App\Modules\ELearning\Filament\Resources\QuestionResource\Pages;

use App\Modules\ELearning\Filament\Resources\QuestionResource;
use App\Modules\ELearning\Services\ELearningService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateQuestion extends CreateRecord
{
    protected static string $resource = QuestionResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ELearningService::class)->addQuestion((int) $data['quiz_id'], $data);
    }
}
