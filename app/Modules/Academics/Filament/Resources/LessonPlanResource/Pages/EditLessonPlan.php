<?php

namespace App\Modules\Academics\Filament\Resources\LessonPlanResource\Pages;

use App\Modules\Academics\Filament\Resources\LessonPlanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLessonPlan extends EditRecord
{
    protected static string $resource = LessonPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
