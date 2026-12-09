<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('income_records')]
#[Fillable(['school_id', 'category', 'amount_kobo', 'description', 'income_date', 'recorded_by'])]
class IncomeRecord extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'income_date' => 'date',
        ];
    }
}
