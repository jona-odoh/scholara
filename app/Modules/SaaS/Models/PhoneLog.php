<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('phone_logs')]
#[Fillable([
    'school_id',
    'caller_name',
    'phone',
    'type',
    'duration_minutes',
    'notes',
    'logged_by',
])]
class PhoneLog extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
        ];
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }
}
