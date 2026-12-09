<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Models\SaaSLog;
use App\Modules\SaaS\Models\SaaSPayment;
use App\Modules\SaaS\Models\SaaSPlan;
use App\Modules\SaaS\Models\SaaSSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaaSService
{
    public const GRACE_PERIOD_DAYS = 7;

    public function __construct(
        protected SchoolStorageService $storageService,
        protected CommunicationService $communicationService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPlan(array $data): SaaSPlan
    {
        return SaaSPlan::query()->create([
            'name' => trim((string) $data['name']),
            'slug' => $data['slug'] ?? Str::slug((string) $data['name']),
            'price_kobo' => (int) ($data['price_kobo'] ?? 0),
            'billing_cycle' => $data['billing_cycle'] ?? 'monthly',
            'duration_days' => (int) ($data['duration_days'] ?? 30),
            'max_students' => (int) ($data['max_students'] ?? 100),
            'max_staff' => (int) ($data['max_staff'] ?? 20),
            'max_storage_mb' => (int) ($data['max_storage_mb'] ?? 500),
            'max_branches' => (int) ($data['max_branches'] ?? 1),
            'features' => $data['features'] ?? [],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePlan(SaaSPlan $plan, array $data): SaaSPlan
    {
        $plan->update($data);

        return $plan->refresh();
    }

    /**
     * Subscribe a school to a SaaS plan. Trial plans start as 'trialing' (14 days); paid plans create an invoice.
     */
    public function subscribeSchool(int $schoolId, int $planId, ?string $billingCycle = null): SaaSSubscription
    {
        School::query()->findOrFail($schoolId);
        /** @var SaaSPlan $plan */
        $plan = SaaSPlan::query()->findOrFail($planId);

        $isTrial = $plan->price_kobo === 0 || str_contains(strtolower($plan->slug), 'trial');
        $durationDays = $isTrial ? ($plan->duration_days ?: 14) : $this->durationForCycle($billingCycle ?? $plan->billing_cycle, $plan->duration_days);

        return DB::transaction(function () use ($schoolId, $plan, $isTrial, $durationDays): SaaSSubscription {
            // Cancel any prior active/trialing subscription
            SaaSSubscription::query()
                ->withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->whereIn('status', ['active', 'trialing'])
                ->update(['status' => 'canceled']);

            $now = now();
            $endsAt = $now->copy()->addDays($durationDays);

            $subscription = SaaSSubscription::query()->withoutSchoolScope()->create([
                'school_id' => $schoolId,
                'saas_plan_id' => $plan->getKey(),
                'status' => $isTrial ? 'trialing' : 'active',
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'trial_ends_at' => $isTrial ? $endsAt : null,
                'grace_ends_at' => $endsAt->copy()->addDays(self::GRACE_PERIOD_DAYS),
                'auto_renew' => true,
                'next_billing_at' => $endsAt,
            ]);

            if (! $isTrial && $plan->price_kobo > 0) {
                $this->createSaaSInvoice($subscription, (int) $plan->price_kobo, 'bank_transfer');
            }

            SaaSLog::query()->create([
                'school_id' => $schoolId,
                'event' => 'subscription_created',
                'message' => "School #{$schoolId} subscribed to {$plan->name} ({$subscription->status}).",
                'context' => ['plan_id' => $plan->getKey(), 'subscription_id' => $subscription->getKey()],
                'created_at' => now(),
            ]);

            return $subscription->load('plan');
        });
    }

    /**
     * Cron check: transition expired/past_due subscriptions and dispatch 7d/3d/1d renewal warnings.
     *
     * @return array{past_due: int, expired: int, warnings_sent: int}
     */
    public function checkSubscriptions(): array
    {
        $now = now();
        $pastDueCount = 0;
        $expiredCount = 0;
        $warningsSent = 0;

        $subscriptions = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->with(['plan', 'school'])
            ->whereIn('status', ['active', 'trialing', 'past_due'])
            ->get();

        foreach ($subscriptions as $sub) {
            $graceEnds = $sub->grace_ends_at ?? $sub->ends_at->copy()->addDays(self::GRACE_PERIOD_DAYS);

            if ($now->greaterThan($graceEnds)) {
                $sub->update(['status' => 'expired']);
                $expiredCount++;

                SaaSLog::query()->create([
                    'school_id' => $sub->school_id,
                    'event' => 'subscription_expired',
                    'message' => "Subscription #{$sub->id} moved to expired after grace period.",
                    'created_at' => $now,
                ]);

                continue;
            }

            if ($now->greaterThan($sub->ends_at) && $sub->status !== 'past_due') {
                $sub->update([
                    'status' => 'past_due',
                    'grace_ends_at' => $graceEnds,
                ]);
                $pastDueCount++;

                SaaSLog::query()->create([
                    'school_id' => $sub->school_id,
                    'event' => 'subscription_past_due',
                    'message' => "Subscription #{$sub->id} moved to past_due.",
                    'created_at' => $now,
                ]);

                continue;
            }

            // Warning reminders at 7, 3, or 1 day(s) before expiry
            $daysLeft = (int) $now->copy()->startOfDay()->diffInDays($sub->ends_at->copy()->startOfDay(), false);
            if (in_array($daysLeft, [7, 3, 1], true)) {
                $admin = User::query()->forSchool((int) $sub->school_id)->first();
                if ($admin !== null) {
                    $this->communicationService->sendEmail(
                        user: $admin,
                        subject: "Scholara Subscription Expiring in {$daysLeft} Day(s)",
                        body: "Your {$sub->plan?->name} subscription expires on {$sub->ends_at->format('M d, Y')}. Renew to avoid interruption.",
                    );
                    $warningsSent++;
                }
            }
        }

        return [
            'past_due' => $pastDueCount,
            'expired' => $expiredCount,
            'warnings_sent' => $warningsSent,
        ];
    }

    /**
     * Initiate subscription renewal and return pending SaaSInvoice.
     */
    public function renewSubscription(int $schoolId, string $paymentMethod = 'bank_transfer'): SaaSInvoice
    {
        /** @var SaaSSubscription $sub */
        $sub = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->with('plan')
            ->where('school_id', $schoolId)
            ->latest('id')
            ->firstOrFail();

        return $this->createSaaSInvoice($sub, (int) ($sub->plan?->price_kobo ?? 0), $paymentMethod);
    }

    /**
     * Verify a bank transfer / manual payment in a DB transaction and extend the subscription.
     */
    public function verifyBankPayment(int $invoiceId, ?string $receiptPath = null, ?User $admin = null): SaaSInvoice
    {
        return DB::transaction(function () use ($invoiceId, $receiptPath, $admin): SaaSInvoice {
            /** @var SaaSInvoice $invoice */
            $invoice = SaaSInvoice::query()->withoutSchoolScope()->findOrFail($invoiceId);
            /** @var SaaSSubscription $subscription */
            $subscription = SaaSSubscription::query()->withoutSchoolScope()->with('plan')->findOrFail($invoice->saas_subscription_id);
            $plan = $subscription->plan;

            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
                'receipt_path' => $receiptPath ?? $invoice->receipt_path,
            ]);

            SaaSPayment::query()->create([
                'saas_invoice_id' => $invoice->getKey(),
                'amount_kobo' => (int) $invoice->amount_kobo,
                'provider' => $invoice->payment_method,
                'reference' => $invoice->payment_reference ?: 'SAAS-PAY-'.strtoupper(Str::random(10)),
                'status' => 'paid',
                'raw_response' => ['verified_by' => $admin?->getKey()],
            ]);

            $extensionDays = match ($plan?->billing_cycle) {
                'termly' => 120,
                'yearly' => 365,
                default => 30,
            };

            $baseDate = $subscription->ends_at->isFuture() ? $subscription->ends_at->copy() : now();
            $newEndsAt = $baseDate->addDays($extensionDays);

            $subscription->update([
                'status' => 'active',
                'ends_at' => $newEndsAt,
                'grace_ends_at' => $newEndsAt->copy()->addDays(self::GRACE_PERIOD_DAYS),
                'last_payment_at' => now(),
                'next_billing_at' => $newEndsAt,
            ]);

            SaaSLog::query()->create([
                'school_id' => $invoice->school_id,
                'event' => 'bank_payment_verified',
                'message' => "Invoice {$invoice->invoice_no} verified; subscription extended by {$extensionDays} days.",
                'created_at' => now(),
            ]);

            return $invoice->refresh();
        });
    }

    /**
     * Return quota consumption & percentages for a school.
     *
     * @return array<string, array{used: int|float, limit: int, percentage: float}>
     */
    public function getQuotaUsage(int $schoolId): array
    {
        $sub = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->with('plan')
            ->where('school_id', $schoolId)
            ->latest('id')
            ->first();

        $plan = $sub?->plan;
        $maxStudents = (int) ($plan?->max_students ?? 10000);
        $maxStaff = (int) ($plan?->max_staff ?? 1000);
        $maxStorageMb = (int) ($plan?->max_storage_mb ?? 1024);
        $maxBranches = (int) ($plan?->max_branches ?? 10);

        $studentsUsed = Student::query()->forSchool($schoolId)->where('status', 'active')->count();
        $staffUsed = User::query()->forSchool($schoolId)->where('is_active', true)->count();
        $storageUsedMb = $this->storageService->getStorageUsage($schoolId)['used_mb'];

        $school = School::query()->find($schoolId);
        $branchesUsed = $school?->school_group_id
            ? School::query()->where('school_group_id', $school->school_group_id)->count()
            : 1;

        return [
            'students' => [
                'used' => $studentsUsed,
                'limit' => $maxStudents,
                'percentage' => $maxStudents > 0 ? round(($studentsUsed / $maxStudents) * 100, 1) : 0.0,
            ],
            'staff' => [
                'used' => $staffUsed,
                'limit' => $maxStaff,
                'percentage' => $maxStaff > 0 ? round(($staffUsed / $maxStaff) * 100, 1) : 0.0,
            ],
            'storage_mb' => [
                'used' => $storageUsedMb,
                'limit' => $maxStorageMb,
                'percentage' => $maxStorageMb > 0 ? round(($storageUsedMb / $maxStorageMb) * 100, 1) : 0.0,
            ],
            'branches' => [
                'used' => $branchesUsed,
                'limit' => $maxBranches,
                'percentage' => $maxBranches > 0 ? round(($branchesUsed / $maxBranches) * 100, 1) : 0.0,
            ],
        ];
    }

    /**
     * Enforce SaaS quota for students, staff, storage_mb, or branches. Throws ValidationException if exceeded.
     *
     * @throws ValidationException
     */
    public function enforceQuota(int $schoolId, string $type): void
    {
        $hasSubscription = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->whereIn('status', ['active', 'trialing', 'past_due'])
            ->exists();

        if (! $hasSubscription) {
            return;
        }

        $usage = $this->getQuotaUsage($schoolId);
        if (! isset($usage[$type])) {
            return;
        }

        if ($usage[$type]['used'] >= $usage[$type]['limit']) {
            throw ValidationException::withMessages([
                'quota' => ["Plan quota exceeded for {$type} ({$usage[$type]['used']}/{$usage[$type]['limit']}). Please upgrade your subscription."],
            ]);
        }
    }

    /**
     * Platform-level SaaS analytics for Super Admin dashboard.
     *
     * @return array<string, int>
     */
    public function getPlatformAnalytics(): array
    {
        $activeSubs = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->with('plan')
            ->where('status', 'active')
            ->get();

        $mrrKobo = (int) $activeSubs->sum(fn (SaaSSubscription $s): int => $s->plan?->monthly_equivalent_kobo ?? 0);

        return [
            'mrr_kobo' => $mrrKobo,
            'arr_kobo' => $mrrKobo * 12,
            'active_schools' => $activeSubs->count(),
            'trialing' => SaaSSubscription::query()->withoutSchoolScope()->where('status', 'trialing')->count(),
            'past_due' => SaaSSubscription::query()->withoutSchoolScope()->where('status', 'past_due')->count(),
            'expired' => SaaSSubscription::query()->withoutSchoolScope()->where('status', 'expired')->count(),
            'churned' => SaaSSubscription::query()->withoutSchoolScope()->where('status', 'canceled')->count(),
            'new_this_month' => School::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'revenue_this_month_kobo' => (int) SaaSPayment::query()
                ->where('status', 'paid')
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('amount_kobo'),
        ];
    }

    protected function createSaaSInvoice(SaaSSubscription $sub, int $amountKobo, string $method): SaaSInvoice
    {
        $seq = str_pad((string) (SaaSInvoice::query()->withoutSchoolScope()->count() + 1), 4, '0', STR_PAD_LEFT);
        $invoiceNo = 'SAAS-'.date('Y').'-'.$seq.'-'.strtoupper(Str::random(3));

        return SaaSInvoice::query()->withoutSchoolScope()->create([
            'school_id' => $sub->school_id,
            'saas_subscription_id' => $sub->getKey(),
            'invoice_no' => $invoiceNo,
            'amount_kobo' => $amountKobo,
            'status' => 'pending',
            'due_date' => now()->addDays(7)->toDateString(),
            'payment_method' => $method,
            'payment_reference' => 'SAAS-REF-'.strtoupper(Str::random(8)),
        ]);
    }

    protected function durationForCycle(string $cycle, int $defaultDays): int
    {
        return match ($cycle) {
            'termly' => 120,
            'yearly' => 365,
            'monthly' => 30,
            default => $defaultDays,
        };
    }
}
