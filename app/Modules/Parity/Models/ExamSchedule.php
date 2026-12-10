<?php

namespace App\Modules\Parity\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Exams\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('exam_schedules')]
#[Fillable([
    'school_id',
    'exam_id',
    'class_id',
    'subject_id',
    'date',
    'start_time',
    'end_time',
    'hall',
    'seat_prefix',
    'seat_assignments',
])]
class ExamSchedule extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'seat_assignments' => 'array',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'exam_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
