<?php

namespace App\Modules\HR\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('appraisals')]
#[Fillable([
    'school_id',
    'user_id',
    'reviewer_id',
    'period',
    'punctuality_score',
    'syllabus_coverage_score',
    'student_pass_rate_score',
    'discipline_score',
    'overall_score',
    'comments',
    'status',
])]
class Appraisal extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'punctuality_score' => 'integer',
            'syllabus_coverage_score' => 'integer',
            'student_pass_rate_score' => 'integer',
            'discipline_score' => 'integer',
            'overall_score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
