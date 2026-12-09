<?php

namespace App\Modules\Communication\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('message_templates')]
#[Fillable([
    'school_id',
    'key',
    'subject',
    'body',
    'channel',
    'is_active',
])]
class MessageTemplate extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
