<?php

namespace App\Modules\Admission\Models;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Database\Factories\StudentFactory;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('students')]
#[UseFactory(StudentFactory::class)]
#[Fillable([
    'school_id',
    'user_id',
    'parent_id',
    'admission_no',
    'roll_no',
    'first_name',
    'last_name',
    'middle_name',
    'gender',
    'dob',
    'class_id',
    'section_id',
    'class_name_backup',
    'arm',
    'admission_date',
    'status',
    'student_category',
    'blood_group',
    'genotype',
    'allergies',
    'medical_notes',
    'medical_history',
    'address',
    'photo_path',
    'emergency_contact_name',
    'emergency_contact_phone',
    'withdrawal_reason',
    'id_card_path',
    'created_by',
])]
class Student extends Model
{
    use BelongsToSchool;

    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'admission_date' => 'date',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim(
            implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name]))
        ));
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            $rawClassId = $student->getAttribute('class_id');

            if (is_string($rawClassId) && $rawClassId !== '' && ! is_numeric($rawClassId) && $student->school_id !== null) {
                $student->setAttribute('class_name_backup', $rawClassId);

                $arm = $student->getAttribute('arm') ?: 'None';
                $schoolClass = SchoolClass::query()
                    ->forSchool((int) $student->school_id)
                    ->where('name', $rawClassId)
                    ->first();

                if ($schoolClass === null) {
                    $schoolClass = SchoolClass::query()
                        ->forSchool((int) $student->school_id)
                        ->create([
                            'school_id' => (int) $student->school_id,
                            'name' => $rawClassId,
                            'arm' => $arm,
                            'capacity' => 30,
                            'status' => 'active',
                        ]);
                }

                $student->setAttribute('class_id', $schoolClass->getKey());
            }
        });
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Parity\Models\Section::class, 'section_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_children', 'student_id', 'parent_id')
            ->withPivot(['school_id', 'relationship', 'is_primary'])
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
