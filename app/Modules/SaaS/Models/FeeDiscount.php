<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('fee_discounts')]
#[Fillable([
    'school_id',
    'student_id',
    'type',
    'percentage',
    'amount_kobo',
    'reason',
    'approved_by',
])]
class FeeDiscount extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'amount_kobo' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
