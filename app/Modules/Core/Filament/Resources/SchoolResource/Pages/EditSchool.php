<?php

namespace App\Modules\Core\Filament\Resources\SchoolResource\Pages;

use App\Modules\Core\Filament\Resources\SchoolResource;
use App\Modules\Core\Models\School;
use App\Modules\Core\Services\SchoolService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSchool extends EditRecord
{
    protected static string $resource = SchoolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var School $record */
        return app(SchoolService::class)->update($record, $data);
    }
}
