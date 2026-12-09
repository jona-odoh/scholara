<?php

namespace App\Modules\Exams\Filament\Resources\AssessmentResource\Pages;

use App\Modules\Exams\Filament\Resources\AssessmentResource;
use App\Modules\Exams\Services\ResultService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAssessment extends CreateRecord
{
    protected static string $resource = AssessmentResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ResultService::class)->createAssessment(
            termId: (int) $data['term_id'],
            classId: (int) $data['class_id'],
            subjectId: (int) $data['subject_id'],
            type: (string) $data['type'],
            maxScore: isset($data['max_score']) ? (int) $data['max_score'] : null,
        );
    }
}
