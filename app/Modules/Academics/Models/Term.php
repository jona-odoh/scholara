<?php

namespace App\Modules\Academics\Models;

use App\Modules\Academics\Database\Factories\TermFactory;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\AcademicYear;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('terms')]
#[UseFactory(TermFactory::class)]
#[Fillable([
    'school_id',
    'academic_year_id',
    'name',
    'starts_at',
    'ends_at',
    'is_current',
])]
class Term extends Model
{
    use BelongsToSchool;

    /** @use HasFactory<TermFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * @return HasMany<Timetable, $this>
     */
    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'term_id');
    }

    /**
     * @return HasMany<LessonPlan, $this>
     */
    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class, 'term_id');
    }
}
