<?php

namespace App\Modules\Universal\Filament\Resources\SkillModuleResource\Pages;

use App\Modules\Universal\Filament\Resources\SkillModuleResource;
use App\Modules\Universal\Services\VocationalService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSkillModule extends CreateRecord
{
    protected static string $resource = SkillModuleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(VocationalService::class)->createModule($data);
    }
}
