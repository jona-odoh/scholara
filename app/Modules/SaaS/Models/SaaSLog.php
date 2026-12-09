<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('saas_logs')]
#[Fillable([
    'school_id',
    'event',
    'message',
    'context',
    'created_at',
])]
class SaaSLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
