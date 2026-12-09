<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('academic_years')]
#[UseFactory(AcademicYearFactory::class)]
#[Fillable([
    'school_id',
    'name',
    'start_date',
    'end_date',
    'is_current',
    'is_active',
])]
class AcademicYear extends Model
{
    use BelongsToSchool;

    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
