<?php

namespace App\Modules\Universal\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('islamic_levels')]
#[Fillable([
    'school_id',
    'name',
    'order',
])]
class IslamicLevel extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }
}
