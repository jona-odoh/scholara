<?php

namespace App\Modules\Hostel\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('hostel_rooms')]
#[Fillable([
    'school_id',
    'hostel_id',
    'room_no',
    'capacity',
    'occupants_count',
    'status',
])]
class HostelRoom extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'occupants_count' => 'integer',
        ];
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class, 'hostel_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class, 'hostel_room_id');
    }

    public function getDisplayLabelAttribute(): string
    {
        $hostelName = $this->hostel?->name ?? 'Hostel';

        return "{$hostelName} — {$this->room_no} ({$this->occupants_count}/{$this->capacity})";
    }
}
