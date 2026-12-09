<?php

namespace App\Modules\Universal\Filament\Resources\IepPlanResource\Pages;

use App\Modules\Universal\Filament\Resources\IepPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIepPlans extends ListRecords
{
    protected static string $resource = IepPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
