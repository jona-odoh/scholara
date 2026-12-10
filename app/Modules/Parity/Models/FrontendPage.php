<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('frontend_pages')]
#[Fillable(['school_id', 'slug', 'title', 'content', 'is_public'])]
class FrontendPage extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}
