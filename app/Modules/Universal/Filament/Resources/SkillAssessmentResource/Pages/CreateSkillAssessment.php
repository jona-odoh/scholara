<?php

namespace App\Modules\Universal\Filament\Resources\SkillAssessmentResource\Pages;

use App\Modules\Universal\Filament\Resources\SkillAssessmentResource;
use App\Modules\Universal\Services\VocationalService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSkillAssessment extends CreateRecord
{
    protected static string $resource = SkillAssessmentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(VocationalService::class)->assessSkill(
            skillModuleId: (int) $data['skill_module_id'],
            studentId: (int) $data['student_id'],
            theoryScore: (float) $data['theory_score'],
            practicalScore: (float) $data['practical_score'],
        );
    }
}
