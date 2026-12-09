<?php

namespace App\Modules\ELearning\Filament\Resources\QuizResource\Pages;

use App\Modules\ELearning\Filament\Resources\QuizResource;
use App\Modules\ELearning\Services\ELearningService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateQuiz extends CreateRecord
{
    protected static string $resource = QuizResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ELearningService::class)->createQuiz($data);
    }
}
