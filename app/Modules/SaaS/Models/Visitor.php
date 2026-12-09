<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('visitors')]
#[Fillable([
    'school_id',
    'visitor_name',
    'phone',
    'purpose',
    'whom_to_see',
    'check_in',
    'check_out',
    'entry_pass_no',
    'status',
    'created_by',
])]
class Visitor extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'check_in' => 'datetime',
            'check_out' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
