<?php

namespace App\Modules\AI\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('analytics_snapshots')]
#[Fillable([
    'school_id',
    'date',
    'metric_key',
    'metric_value',
    'metadata',
])]
class AnalyticsSnapshot extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'metric_value' => 'float',
            'metadata' => 'array',
        ];
    }
}
