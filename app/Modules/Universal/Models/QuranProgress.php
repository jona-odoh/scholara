<?php

namespace App\Modules\Universal\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('quran_progress')]
#[Fillable([
    'school_id',
    'student_id',
    'surah_name',
    'surah_no',
    'ayah_from',
    'ayah_to',
    'status',
    'memorized_at',
    'teacher_id',
])]
class QuranProgress extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'surah_no' => 'integer',
            'ayah_from' => 'integer',
            'ayah_to' => 'integer',
            'memorized_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
