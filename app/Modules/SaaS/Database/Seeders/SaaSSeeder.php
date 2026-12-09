<?php

namespace App\Modules\SaaS\Database\Seeders;

use App\Modules\Core\Models\School;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Models\SaaSPlan;
use App\Modules\SaaS\Models\SaaSSubscription;
use App\Modules\SaaS\Services\SaaSService;
use Illuminate\Database\Seeder;

class SaaSSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(SaaSService::class);

        $plansData = [
            ['name' => 'Trial', 'slug' => 'trial', 'price_kobo' => 0, 'billing_cycle' => 'monthly', 'duration_days' => 14, 'max_students' => 100, 'max_staff' => 20, 'max_storage_mb' => 500, 'max_branches' => 1, 'features' => ['portal', 'attendance'], 'sort_order' => 1],
            ['name' => 'Basic', 'slug' => 'basic', 'price_kobo' => 1500000, 'billing_cycle' => 'monthly', 'duration_days' => 30, 'max_students' => 300, 'max_staff' => 50, 'max_storage_mb' => 2048, 'max_branches' => 1, 'features' => ['portal', 'cbt', 'finance'], 'sort_order' => 2],
            ['name' => 'Termly', 'slug' => 'termly', 'price_kobo' => 4000000, 'billing_cycle' => 'termly', 'duration_days' => 120, 'max_students' => 1000, 'max_staff' => 120, 'max_storage_mb' => 5120, 'max_branches' => 3, 'features' => ['portal', 'cbt', 'finance', 'ai', 'hostel'], 'sort_order' => 3],
            ['name' => 'Enterprise', 'slug' => 'enterprise', 'price_kobo' => 15000000, 'billing_cycle' => 'yearly', 'duration_days' => 365, 'max_students' => 10000, 'max_staff' => 1000, 'max_storage_mb' => 20480, 'max_branches' => 20, 'features' => ['all'], 'sort_order' => 4],
        ];

        $plans = [];
        foreach ($plansData as $pd) {
            $plans[$pd['slug']] = SaaSPlan::query()->where('slug', $pd['slug'])->first() ?? $service->createPlan($pd);
        }

        if (SaaSSubscription::query()->withoutSchoolScope()->exists()) {
            return;
        }

        $schools = School::query()->orderBy('id')->limit(3)->get();
        if ($schools->count() >= 1) {
            // 1 active subscription (Enterprise) + paid invoice
            $sub1 = $service->subscribeSchool($schools[0]->id, $plans['enterprise']->id);
            $inv1 = SaaSInvoice::query()->withoutSchoolScope()->where('saas_subscription_id', $sub1->id)->first();
            if ($inv1 !== null) {
                $service->verifyBankPayment($inv1->id);
            }
        }
        if ($schools->count() >= 2) {
            // 1 trialing subscription
            $service->subscribeSchool($schools[1]->id, $plans['trial']->id);
        }
        if ($schools->count() >= 3) {
            // 1 past_due subscription + pending invoice
            $sub3 = $service->subscribeSchool($schools[2]->id, $plans['termly']->id);
            $sub3->update([
                'status' => 'past_due',
                'ends_at' => now()->subDays(2),
                'grace_ends_at' => now()->addDays(5),
            ]);
        }
    }
}
