<?php

namespace App\Modules\Universal\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('iep_goals')]
#[Fillable([
    'school_id',
    'iep_plan_id',
    'goal_title',
    'target_percentage',
    'current_percentage',
    'status',
    'reviewed_at',
])]
class IepGoal extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'target_percentage' => 'integer',
            'current_percentage' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(IepPlan::class, 'iep_plan_id');
    }
}
