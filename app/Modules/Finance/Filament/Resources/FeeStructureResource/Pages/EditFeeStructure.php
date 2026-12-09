<?php

namespace App\Modules\Finance\Filament\Resources\FeeStructureResource\Pages;

use App\Modules\Finance\Filament\Resources\FeeStructureResource;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Services\FeeService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditFeeStructure extends EditRecord
{
    protected static string $resource = FeeStructureResource::class;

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
        /** @var FeeStructure $record */
        return app(FeeService::class)->updateFeeStructure($record, $data);
    }
}
