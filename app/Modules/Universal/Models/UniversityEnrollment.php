<?php

namespace App\Modules\Universal\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\AcademicYear;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('university_enrollments')]
#[Fillable([
    'school_id',
    'student_id',
    'university_course_id',
    'semester',
    'academic_year_id',
    'coursework_score',
    'exam_score',
    'total_score',
    'grade',
    'grade_point',
    'status',
])]
class UniversityEnrollment extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'coursework_score' => 'float',
            'exam_score' => 'float',
            'total_score' => 'float',
            'grade_point' => 'float',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(UniversityCourse::class, 'university_course_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
