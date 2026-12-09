<?php

namespace App\Modules\Universal\Filament\Resources\SkillModuleResource\Pages;

use App\Modules\Universal\Filament\Resources\SkillModuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSkillModules extends ListRecords
{
    protected static string $resource = SkillModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
