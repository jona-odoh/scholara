<?php

namespace App\Modules\SaaS\Models;

use App\Modules\Core\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('saas_subscriptions')]
#[Fillable([
    'school_id',
    'saas_plan_id',
    'status',
    'starts_at',
    'ends_at',
    'trial_ends_at',
    'grace_ends_at',
    'auto_renew',
    'last_payment_at',
    'next_billing_at',
])]
class SaaSSubscription extends Model
{
    use BelongsToSchool;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'auto_renew' => 'boolean',
            'last_payment_at' => 'datetime',
            'next_billing_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SaaSPlan::class, 'saas_plan_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SaaSInvoice::class, 'saas_subscription_id');
    }
}
