<?php

namespace App\Modules\HR\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('job_applications')]
#[Fillable([
    'school_id',
    'job_posting_id',
    'full_name',
    'email',
    'phone',
    'cv_path',
    'cover_letter',
    'status',
    'notes',
])]
class JobApplication extends Model
{
    use BelongsToSchool;

    /**
     * @return BelongsTo<JobPosting, $this>
     */
    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }
}
