<?php

namespace App\Modules\AI\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Table('ai_insights')]
#[Fillable([
    'school_id',
    'type',
    'related_type',
    'related_id',
    'title',
    'description',
    'confidence_score',
    'severity',
    'data',
    'is_read',
    'is_actioned',
    'action_taken',
    'generated_at',
])]
class AiInsight extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'confidence_score' => 'float',
            'data' => 'array',
            'is_read' => 'boolean',
            'is_actioned' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    public function related(): MorphTo
    {
        return $this->morphTo('related');
    }
}
