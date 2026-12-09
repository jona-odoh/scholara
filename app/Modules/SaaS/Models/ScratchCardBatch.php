<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('scratch_card_batches')]
#[Fillable([
    'school_id',
    'batch_no',
    'quantity',
    'value_kobo',
    'total_value_kobo',
    'created_by',
])]
class ScratchCardBatch extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'value_kobo' => 'integer',
            'total_value_kobo' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
