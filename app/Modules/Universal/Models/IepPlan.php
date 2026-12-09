<?php

namespace App\Modules\Universal\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('iep_plans')]
#[Fillable([
    'school_id',
    'student_id',
    'disability_type',
    'support_needs',
    'therapist_name',
    'accommodations',
    'start_date',
    'end_date',
    'status',
    'created_by',
])]
class IepPlan extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'accommodations' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(IepGoal::class, 'iep_plan_id');
    }
}
