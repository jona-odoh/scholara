<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('scratch_cards')]
#[Fillable([
    'school_id',
    'batch_no',
    'pin_code',
    'serial_no',
    'value_kobo',
    'status',
    'generated_by',
    'used_by_student_id',
    'used_at',
    'expires_at',
])]
class ScratchCard extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'value_kobo' => 'integer',
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'used_by_student_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function getMaskedPinAttribute(): string
    {
        $pin = (string) $this->pin_code;
        if (strlen($pin) <= 4) {
            return $pin;
        }

        return str_repeat('*', strlen($pin) - 4).substr($pin, -4);
    }
}
