<?php

namespace App\Modules\Transport\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('bus_routes')]
#[Fillable([
    'school_id',
    'route_name',
    'pickup_points',
    'driver_id',
    'vehicle_plate',
    'capacity',
    'status',
])]
class BusRoute extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'pickup_points' => 'array',
            'capacity' => 'integer',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TransportSubscription::class, 'bus_route_id');
    }
}
