<?php

namespace App\Modules\ELearning\Filament\Resources\LessonResource\Pages;

use App\Modules\ELearning\Filament\Resources\LessonResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
