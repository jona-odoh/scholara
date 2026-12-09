<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('saas_plans')]
#[Fillable([
    'name',
    'slug',
    'price_kobo',
    'billing_cycle',
    'duration_days',
    'max_students',
    'max_staff',
    'max_storage_mb',
    'max_branches',
    'features',
    'is_active',
    'sort_order',
])]
class SaaSPlan extends Model
{
    protected function casts(): array
    {
        return [
            'price_kobo' => 'integer',
            'duration_days' => 'integer',
            'max_students' => 'integer',
            'max_staff' => 'integer',
            'max_storage_mb' => 'integer',
            'max_branches' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SaaSSubscription::class, 'saas_plan_id');
    }

    public function getMonthlyEquivalentKoboAttribute(): int
    {
        return match ($this->billing_cycle) {
            'yearly' => (int) round($this->price_kobo / 12),
            'termly' => (int) round($this->price_kobo / 4),
            default => (int) $this->price_kobo,
        };
    }
}
