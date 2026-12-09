<?php

namespace App\Modules\Finance\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('expenses')]
#[Fillable([
    'school_id',
    'category',
    'amount_kobo',
    'description',
    'receipt_path',
    'spent_by',
    'approved_by',
    'expense_date',
])]
class Expense extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'expense_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function spender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'spent_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
