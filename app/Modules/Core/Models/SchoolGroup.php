<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('school_groups')]
#[Fillable([
    'name',
    'owner_id',
    'logo_path',
    'subscription_plan',
    'subscription_expires_at',
    'max_schools',
    'max_students',
])]
class SchoolGroup extends Model
{
    protected function casts(): array
    {
        return [
            'subscription_expires_at' => 'datetime',
            'max_schools' => 'integer',
            'max_students' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class, 'school_group_id');
    }
}
