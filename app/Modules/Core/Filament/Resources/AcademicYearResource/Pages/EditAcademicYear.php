<?php

namespace App\Modules\Core\Filament\Resources\AcademicYearResource\Pages;

use App\Modules\Core\Filament\Resources\AcademicYearResource;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Services\AcademicYearService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAcademicYear extends EditRecord
{
    protected static string $resource = AcademicYearResource::class;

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
        /** @var AcademicYear $record */
        return app(AcademicYearService::class)->update($record, $data);
    }
}
