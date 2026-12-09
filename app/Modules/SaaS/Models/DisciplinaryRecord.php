<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('disciplinary_records')]
#[Fillable([
    'school_id',
    'student_id',
    'incident_date',
    'type',
    'description',
    'action_taken',
    'reported_by',
])]
class DisciplinaryRecord extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
