<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('guardian_feedbacks')]
#[Fillable([
    'school_id',
    'guardian_id',
    'subject',
    'message',
    'admin_reply',
    'replied_by',
    'replied_at',
    'status',
])]
class GuardianFeedback extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }
}
