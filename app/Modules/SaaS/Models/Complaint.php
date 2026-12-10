<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('complaints')]
#[Fillable([
    'school_id',
    'ticket_no',
    'complainant_name',
    'complainant_type',
    'subject',
    'description',
    'status',
    'assigned_to',
    'resolution',
])]
class Complaint extends Model
{
    use BelongsToSchool;

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
