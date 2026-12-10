<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('school_files')]
#[Fillable([
    'school_id',
    'file_name',
    'path',
    'category',
    'uploaded_by',
])]
class SchoolFile extends Model
{
    use BelongsToSchool;

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
