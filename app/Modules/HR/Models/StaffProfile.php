<?php

namespace App\Modules\HR\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('staff_profiles')]
#[Fillable([
    'school_id',
    'user_id',
    'staff_no',
    'department',
    'position',
    'qualification',
    'employment_type',
    'date_joined',
    'basic_salary_kobo',
    'bank_name',
    'account_number',
    'account_name',
    'pension_pfa',
    'tax_id',
    'documents',
    'status',
])]
class StaffProfile extends Model
{
    use BelongsToSchool;
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_joined' => 'date',
            'basic_salary_kobo' => 'integer',
            'documents' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Payroll, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class, 'user_id', 'user_id');
    }
}
