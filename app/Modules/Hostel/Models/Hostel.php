<?php

namespace App\Modules\Hostel\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('hostels')]
#[Fillable([
    'school_id',
    'name',
    'gender',
    'capacity',
    'warden_id',
    'status',
])]
class Hostel extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function warden(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warden_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class, 'hostel_id');
    }
}
