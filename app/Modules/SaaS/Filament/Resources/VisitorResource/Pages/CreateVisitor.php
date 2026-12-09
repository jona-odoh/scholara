<?php

namespace App\Modules\SaaS\Filament\Resources\VisitorResource\Pages;

use App\Modules\SaaS\Filament\Resources\VisitorResource;
use App\Modules\SaaS\Services\FrontOfficeService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVisitor extends CreateRecord
{
    protected static string $resource = VisitorResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(FrontOfficeService::class)->checkInVisitor($data);
    }
}
