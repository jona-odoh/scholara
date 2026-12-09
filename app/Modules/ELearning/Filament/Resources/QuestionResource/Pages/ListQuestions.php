<?php

namespace App\Modules\ELearning\Filament\Resources\QuestionResource\Pages;

use App\Modules\ELearning\Filament\Resources\QuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
