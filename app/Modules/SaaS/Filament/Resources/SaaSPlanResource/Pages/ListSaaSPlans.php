<?php

namespace App\Modules\SaaS\Filament\Resources\SaaSPlanResource\Pages;

use App\Modules\SaaS\Filament\Resources\SaaSPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSaaSPlans extends ListRecords
{
    protected static string $resource = SaaSPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
