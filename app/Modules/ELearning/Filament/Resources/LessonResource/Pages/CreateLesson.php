<?php

namespace App\Modules\ELearning\Filament\Resources\LessonResource\Pages;

use App\Modules\ELearning\Filament\Resources\LessonResource;
use App\Modules\ELearning\Services\ELearningService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLesson extends CreateRecord
{
    protected static string $resource = LessonResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ELearningService::class)->createLesson($data);
    }
}
