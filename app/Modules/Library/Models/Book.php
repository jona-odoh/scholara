<?php

namespace App\Modules\Library\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('books')]
#[Fillable([
    'school_id',
    'title',
    'author',
    'isbn',
    'category',
    'publisher',
    'year',
    'copies_total',
    'copies_available',
    'shelf_location',
    'cover_image',
])]
class Book extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'copies_total' => 'integer',
            'copies_available' => 'integer',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class, 'book_id');
    }
}
