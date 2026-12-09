<?php

namespace App\Modules\Exams\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('report_cards')]
#[Fillable([
    'school_id',
    'student_id',
    'term_id',
    'class_id',
    'average',
    'position',
    'total_students',
    'attendance_percentage',
    'teacher_remark',
    'principal_remark',
    'psychomotor',
    'pdf_path',
    'is_published',
])]
class ReportCard extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'average' => 'decimal:2',
            'position' => 'integer',
            'total_students' => 'integer',
            'attendance_percentage' => 'decimal:2',
            'psychomotor' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'term_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
