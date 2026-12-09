<?php

namespace App\Modules\Timetable\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('timetable_slots')]
#[Fillable([
    'school_id',
    'class_id',
    'subject_id',
    'teacher_id',
    'day_of_week',
    'start_time',
    'end_time',
    'room',
])]
class TimetableSlot extends Model
{
    use BelongsToSchool;

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function getDayLabelAttribute(): string
    {
        return match (strtolower((string) $this->day_of_week)) {
            'mon' => 'Monday',
            'tue' => 'Tuesday',
            'wed' => 'Wednesday',
            'thu' => 'Thursday',
            'fri' => 'Friday',
            'sat' => 'Saturday',
            default => ucfirst((string) $this->day_of_week),
        };
    }
}
