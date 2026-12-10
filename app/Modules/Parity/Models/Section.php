<?php

namespace App\Modules\Parity\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('sections')]
#[Fillable([
    'school_id',
    'class_id',
    'name',
    'capacity',
    'teacher_id',
])]
class Section extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'section_id');
    }
}
