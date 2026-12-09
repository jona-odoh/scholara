<?php

namespace App\Modules\Transport\Models;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('transport_subscriptions')]
#[Fillable([
    'school_id',
    'student_id',
    'bus_route_id',
    'pickup_point',
    'fee_kobo',
    'term_id',
    'status',
])]
class TransportSubscription extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'fee_kobo' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function busRoute(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'term_id');
    }
}
