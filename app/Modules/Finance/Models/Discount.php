<?php

namespace App\Modules\Finance\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Table('discounts')]
#[Fillable([
    'school_id',
    'name',
    'type',
    'value',
    'applies_to',
    'is_active',
])]
class Discount extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_discounts', 'discount_id', 'student_id')
            ->withPivot(['school_id', 'approved_by'])
            ->withTimestamps();
    }
}
