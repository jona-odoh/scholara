<?php

namespace App\Modules\Parity\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use App\Modules\Exams\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('exam_suggestions')]
#[Fillable([
    'school_id',
    'exam_id',
    'subject_id',
    'class_id',
    'section_id',
    'title',
    'content',
    'file_path',
    'created_by',
])]
class ExamSuggestion extends Model
{
    use BelongsToSchool;

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'exam_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
