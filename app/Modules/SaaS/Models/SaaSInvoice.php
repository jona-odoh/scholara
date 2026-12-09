<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('saas_invoices')]
#[Fillable([
    'school_id',
    'saas_subscription_id',
    'invoice_no',
    'amount_kobo',
    'status',
    'due_date',
    'paid_at',
    'payment_method',
    'payment_reference',
    'receipt_path',
])]
class SaaSInvoice extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SaaSSubscription::class, 'saas_subscription_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SaaSPayment::class, 'saas_invoice_id');
    }
}
