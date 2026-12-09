<?php

namespace App\Modules\Academics\Filament\Resources\LessonPlanResource\Pages;

use App\Modules\Academics\Filament\Resources\LessonPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLessonPlans extends ListRecords
{
    protected static string $resource = LessonPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
