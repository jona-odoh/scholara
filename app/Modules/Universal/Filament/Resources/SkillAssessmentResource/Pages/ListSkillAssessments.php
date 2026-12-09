<?php

namespace App\Modules\Universal\Filament\Resources\SkillAssessmentResource\Pages;

use App\Modules\Universal\Filament\Resources\SkillAssessmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSkillAssessments extends ListRecords
{
    protected static string $resource = SkillAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
