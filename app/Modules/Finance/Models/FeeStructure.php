<?php

namespace App\Modules\Finance\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('fee_structures')]
#[Fillable([
    'school_id',
    'class_id',
    'term_id',
    'name',
    'amount_kobo',
    'is_mandatory',
    'due_date',
    'is_active',
])]
class FeeStructure extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'is_mandatory' => 'boolean',
            'due_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'term_id');
    }
}
