<?php

namespace App\Modules\Academics\Filament\Resources\TermResource\Pages;

use App\Modules\Academics\Filament\Resources\TermResource;
use App\Modules\Academics\Services\AcademicsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTerm extends CreateRecord
{
    protected static string $resource = TermResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AcademicsService::class)->createTerm($data);
    }
}
