<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('postal_logs')]
#[Fillable([
    'school_id',
    'type',
    'sender_receiver',
    'subject',
    'tracking_no',
    'date',
    'status',
])]
class PostalLog extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
