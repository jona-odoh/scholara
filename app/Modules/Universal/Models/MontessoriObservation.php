<?php

namespace App\Modules\Universal\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('montessori_observations')]
#[Fillable([
    'school_id',
    'student_id',
    'area',
    'activity',
    'level',
    'observation_date',
    'notes',
    'guide_id',
])]
class MontessoriObservation extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'observation_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guide_id');
    }
}
