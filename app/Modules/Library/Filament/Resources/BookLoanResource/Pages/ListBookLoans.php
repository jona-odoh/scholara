<?php

namespace App\Modules\Library\Filament\Resources\BookLoanResource\Pages;

use App\Modules\Library\Filament\Resources\BookLoanResource;
use Filament\Resources\Pages\ListRecords;

class ListBookLoans extends ListRecords
{
    protected static string $resource = BookLoanResource::class;
}
