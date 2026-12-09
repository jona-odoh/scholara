<?php

namespace App\Modules\Admission\Models;

use App\Modules\Admission\Database\Factories\ApplicationFactory;
use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('applications')]
#[UseFactory(ApplicationFactory::class)]
#[Fillable([
    'school_id',
    'reference_code',
    'first_name',
    'last_name',
    'middle_name',
    'gender',
    'dob',
    'class_applying_for',
    'term',
    'guardian_name',
    'guardian_phone',
    'guardian_email',
    'guardian_relationship',
    'previous_school',
    'address',
    'status',
    'entrance_score',
    'interview_notes',
    'rejection_reason',
    'documents',
    'applied_at',
    'processed_by',
])]
class Application extends Model
{
    use BelongsToSchool;

    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'entrance_score' => 'decimal:2',
            'documents' => 'array',
            'applied_at' => 'datetime',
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function uploadedDocuments(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
