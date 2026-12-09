<?php

namespace App\Modules\Universal\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('skill_modules')]
#[Fillable([
    'school_id',
    'title',
    'trade',
    'duration_weeks',
    'level',
])]
class SkillModule extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'duration_weeks' => 'integer',
        ];
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(SkillAssessment::class, 'skill_module_id');
    }
}
