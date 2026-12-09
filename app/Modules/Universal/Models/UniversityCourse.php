<?php

namespace App\Modules\Universal\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('university_courses')]
#[Fillable([
    'school_id',
    'code',
    'title',
    'credit_units',
    'semester',
    'level',
    'department',
    'lecturer_id',
])]
class UniversityCourse extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'credit_units' => 'integer',
            'level' => 'integer',
        ];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(UniversityEnrollment::class, 'university_course_id');
    }
}
