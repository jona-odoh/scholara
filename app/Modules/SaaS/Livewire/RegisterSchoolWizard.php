<?php

namespace App\Modules\SaaS\Livewire;

use App\Modules\SaaS\Models\SaaSPlan;
use App\Modules\SaaS\Services\OnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Register Your School — Scholara')]
class RegisterSchoolWizard extends Component
{
    public int $step = 1;

    // Step 1: Proprietor
    public string $admin_name = '';

    public string $admin_email = '';

    public string $admin_phone = '';

    public string $admin_password = '';

    // Step 2: School
    public string $school_name = '';

    public string $school_slug = '';

    public string $school_type = 'secondary';

    public string $school_address = '';

    public string $school_phone = '';

    // Step 3: Plan
    public ?int $plan_id = null;

    public ?string $completedPortalUrl = null;

    public function mount(): void
    {
        $requestedPlan = request()->query('plan');
        if (is_string($requestedPlan) && $requestedPlan !== '') {
            $matched = SaaSPlan::query()->where('is_active', true)->where('slug', $requestedPlan)->value('id');
            if ($matched !== null) {
                $this->plan_id = (int) $matched;

                return;
            }
        }

        $this->plan_id = SaaSPlan::query()->where('is_active', true)->orderBy('sort_order')->value('id');
    }

    public function updatedSchoolName(): void
    {
        if ($this->school_slug === '') {
            $this->school_slug = Str::slug($this->school_name);
        }
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'admin_name' => ['required', 'string', 'max:120'],
                'admin_email' => ['required', 'email'],
                'admin_phone' => ['required', 'string', 'max:32'],
                'admin_password' => ['required', 'string', 'min:8'],
            ]);
            $this->step = 2;
        } elseif ($this->step === 2) {
            $this->validate([
                'school_name' => ['required', 'string', 'max:200'],
                'school_slug' => ['required', 'string', 'max:120'],
                'school_type' => ['required', 'string'],
            ]);
            $this->step = 3;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function submit(OnboardingService $onboardingService): void
    {
        $this->validate([
            'plan_id' => ['required', 'integer'],
        ]);

        $result = $onboardingService->registerSchool([
            'admin_name' => $this->admin_name,
            'admin_email' => $this->admin_email,
            'admin_phone' => $this->admin_phone,
            'admin_password' => $this->admin_password,
            'school_name' => $this->school_name,
            'school_slug' => $this->school_slug,
            'school_type' => $this->school_type,
            'school_address' => $this->school_address,
            'school_phone' => $this->school_phone,
            'plan_id' => $this->plan_id,
        ]);

        $this->completedPortalUrl = $result['portal_url'];
        $this->step = 4;
    }

    public function render(): View
    {
        return view('saas::public.register-school', [
            'plans' => SaaSPlan::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
