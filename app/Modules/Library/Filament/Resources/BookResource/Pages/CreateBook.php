<?php

namespace App\Modules\Library\Filament\Resources\BookResource\Pages;

use App\Modules\Library\Filament\Resources\BookResource;
use App\Modules\Library\Services\LibraryService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBook extends CreateRecord
{
    protected static string $resource = BookResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(LibraryService::class)->addBook($data);
    }
}
