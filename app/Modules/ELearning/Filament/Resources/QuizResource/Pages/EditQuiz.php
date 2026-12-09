<?php

namespace App\Modules\ELearning\Filament\Resources\QuizResource\Pages;

use App\Modules\ELearning\Filament\Resources\QuizResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuiz extends EditRecord
{
    protected static string $resource = QuizResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
