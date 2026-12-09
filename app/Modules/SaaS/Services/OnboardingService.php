<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\SaaSPlan;
use App\Modules\SaaS\Models\SaaSSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class OnboardingService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SchoolStorageService $storageService,
        protected SaaSService $saasService,
        protected CommunicationService $communicationService,
    ) {}

    /**
     * Atomically onboard a new school: School + School Admin User + School Folders + Subscription + Welcome notice.
     * Rolls back everything if any step fails.
     *
     * @param  array<string, mixed>  $data
     * @return array{school: School, admin: User, subscription: SaaSSubscription, portal_url: string}
     *
     * @throws ValidationException
     */
    public function registerSchool(array $data): array
    {
        $adminEmail = strtolower(trim((string) ($data['admin_email'] ?? '')));
        $schoolName = trim((string) ($data['school_name'] ?? ''));
        $slug = Str::slug((string) ($data['school_slug'] ?? $schoolName));

        if ($adminEmail === '' || $schoolName === '' || $slug === '') {
            throw ValidationException::withMessages([
                'school_name' => ['School name, slug, and proprietor email are required.'],
            ]);
        }

        if (User::query()->withoutSchoolScope()->where('email', $adminEmail)->exists()) {
            throw ValidationException::withMessages([
                'admin_email' => ['An account with this email already exists.'],
            ]);
        }

        if (School::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'school_slug' => ['This school URL slug is already taken.'],
            ]);
        }

        $planId = (int) ($data['plan_id'] ?? 0);
        $plan = $planId > 0
            ? SaaSPlan::query()->find($planId)
            : SaaSPlan::query()->where('slug', 'trial')->first() ?? SaaSPlan::query()->orderBy('sort_order')->first();

        if ($plan === null) {
            throw ValidationException::withMessages([
                'plan_id' => ['Selected subscription plan does not exist.'],
            ]);
        }

        return DB::transaction(function () use ($data, $adminEmail, $schoolName, $slug, $plan): array {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $schoolName) ?: 'SCH', 0, 3)).'-'.strtoupper(Str::random(4));

            $school = School::query()->create([
                'name' => $schoolName,
                'slug' => $slug,
                'code' => $code,
                'school_type' => $data['school_type'] ?? 'secondary',
                'email' => $data['school_email'] ?? $adminEmail,
                'phone' => $data['school_phone'] ?? ($data['admin_phone'] ?? null),
                'address' => $data['school_address'] ?? null,
                'timezone' => 'Africa/Lagos',
                'currency' => 'NGN',
                'locale' => $data['locale'] ?? 'en',
                'branding' => [
                    'primary_color' => $data['primary_color'] ?? '#1A1B4B',
                    'secondary_color' => $data['secondary_color'] ?? '#E9B44C',
                ],
                'is_active' => true,
            ]);

            $admin = User::query()->withoutSchoolScope()->create([
                'school_id' => $school->getKey(),
                'name' => trim((string) ($data['admin_name'] ?? 'School Administrator')),
                'email' => $adminEmail,
                'phone' => $data['admin_phone'] ?? null,
                'password' => Hash::make((string) ($data['admin_password'] ?? 'password')),
                'is_active' => true,
            ]);

            Role::findOrCreate('school_admin', 'web');
            Role::findOrCreate('admin', 'web');
            $this->tenantContext->runFor((int) $school->getKey(), function () use ($admin): void {
                $admin->assignRole(['school_admin', 'admin']);
            });

            // Create isolated per-school storage folders
            $this->storageService->ensureSchoolFolders((int) $school->getKey());

            // Create SaaS subscription (trialing for trial plan)
            $subscription = $this->saasService->subscribeSchool(
                schoolId: (int) $school->getKey(),
                planId: (int) $plan->getKey(),
                billingCycle: $plan->billing_cycle,
            );

            $portalUrl = url("/{$school->slug}/portal/login");

            // Send welcome email via CommunicationService
            $this->communicationService->sendEmail(
                user: $admin,
                subject: "Welcome to Scholara — {$school->name}",
                body: "Your school {$school->name} is live! Login at {$portalUrl} with {$admin->email}.",
            );

            return [
                'school' => $school,
                'admin' => $admin,
                'subscription' => $subscription,
                'portal_url' => $portalUrl,
            ];
        });
    }
}
