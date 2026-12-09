<?php

namespace App\Modules\Hostel\Models;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('hostel_allocations')]
#[Fillable([
    'school_id',
    'student_id',
    'hostel_room_id',
    'term_id',
    'bed_no',
    'allocated_at',
    'vacated_at',
    'status',
])]
class HostelAllocation extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'allocated_at' => 'datetime',
            'vacated_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'term_id');
    }
}
