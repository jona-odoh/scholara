<?php

namespace App\Modules\Parity\Models;

use App\Modules\Academics\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('exam_attendances')]
#[Fillable([
    'school_id',
    'exam_id',
    'student_id',
    'subject_id',
    'status',
    'marked_by',
])]
class ExamAttendance extends Model
{
    use BelongsToSchool;

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
