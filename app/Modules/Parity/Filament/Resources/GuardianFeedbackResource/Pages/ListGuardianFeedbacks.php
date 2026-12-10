<?php

namespace App\Modules\Parity\Filament\Resources\GuardianFeedbackResource\Pages;

use App\Modules\Parity\Filament\Resources\GuardianFeedbackResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGuardianFeedbacks extends ListRecords
{
    protected static string $resource = GuardianFeedbackResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
