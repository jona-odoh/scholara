<?php

namespace App\Modules\Academics\Filament\Resources\TermResource\Pages;

use App\Modules\Academics\Filament\Resources\TermResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTerm extends EditRecord
{
    protected static string $resource = TermResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
