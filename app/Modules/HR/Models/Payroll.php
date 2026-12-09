<?php

namespace App\Modules\HR\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('payrolls')]
#[Fillable([
    'school_id',
    'user_id',
    'month',
    'basic_salary_kobo',
    'allowances_kobo',
    'allowances_breakdown',
    'deductions_kobo',
    'deductions_breakdown',
    'gross_kobo',
    'net_kobo',
    'status',
    'approved_by',
    'paid_at',
    'payslip_pdf_path',
    'notes',
])]
class Payroll extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'basic_salary_kobo' => 'integer',
            'allowances_kobo' => 'integer',
            'allowances_breakdown' => 'array',
            'deductions_kobo' => 'integer',
            'deductions_breakdown' => 'array',
            'gross_kobo' => 'integer',
            'net_kobo' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<StaffProfile, $this>
     */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'user_id', 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
