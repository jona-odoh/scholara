<?php

namespace App\Modules\Parity\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('galleries')]
#[Fillable(['school_id', 'title', 'description', 'cover_image', 'is_public'])]
class Gallery extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class, 'gallery_id');
    }
}
