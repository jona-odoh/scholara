<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('saas_payments')]
#[Fillable([
    'saas_invoice_id',
    'amount_kobo',
    'provider',
    'reference',
    'status',
    'raw_response',
])]
class SaaSPayment extends Model
{
    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'raw_response' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SaaSInvoice::class, 'saas_invoice_id');
    }
}
