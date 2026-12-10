<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('id_cards')]
#[Fillable([
    'school_id',
    'user_type',
    'user_id',
    'card_no',
    'qr_data',
    'emergency_contact',
    'template',
    'issued_at',
    'expires_at',
    'status',
    'pdf_path',
])]
class IdCard extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
