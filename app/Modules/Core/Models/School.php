<?php

namespace App\Modules\Core\Models;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('schools')]
#[UseFactory(SchoolFactory::class)]
#[Fillable([
    'name',
    'slug',
    'code',
    'email',
    'phone',
    'address',
    'domain',
    'logo_path',
    'timezone',
    'currency',
    'settings',
    'is_active',
])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'school_id');
    }

    /**
     * @return HasMany<AcademicYear, $this>
     */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class, 'school_id');
    }

    /**
     * @return HasOne<AcademicYear, $this>
     */
    public function currentAcademicYear(): HasOne
    {
        return $this->hasOne(AcademicYear::class, 'school_id')
            ->where('is_current', true);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'school_id');
    }
}
