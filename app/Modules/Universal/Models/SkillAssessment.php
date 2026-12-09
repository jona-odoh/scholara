<?php

namespace App\Modules\Universal\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('skill_assessments')]
#[Fillable([
    'school_id',
    'skill_module_id',
    'student_id',
    'theory_score',
    'practical_score',
    'total',
    'competency',
    'assessed_by',
    'assessed_at',
])]
class SkillAssessment extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'theory_score' => 'float',
            'practical_score' => 'float',
            'total' => 'float',
            'assessed_at' => 'datetime',
        ];
    }

    public function skillModule(): BelongsTo
    {
        return $this->belongsTo(SkillModule::class, 'skill_module_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
