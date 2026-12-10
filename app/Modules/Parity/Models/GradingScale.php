<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('grading_scales')]
#[Fillable(['school_id', 'grade', 'min_score', 'max_score', 'grade_point', 'remark'])]
class GradingScale extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'min_score' => 'float',
            'max_score' => 'float',
            'grade_point' => 'float',
        ];
    }
}
