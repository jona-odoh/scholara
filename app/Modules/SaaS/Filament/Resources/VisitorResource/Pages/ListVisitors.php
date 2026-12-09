<?php

namespace App\Modules\SaaS\Filament\Resources\VisitorResource\Pages;

use App\Modules\SaaS\Filament\Resources\VisitorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVisitors extends ListRecords
{
    protected static string $resource = VisitorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
