@php
    use App\Modules\Finance\Services\FeeService;
@endphp
<div style="min-height: 100vh; background: #F8F7FF; padding: 2rem 1rem; font-family: Inter, system-ui, sans-serif;">
    <div style="max-width: 640px; margin: 0 auto; background: #fff; border-radius: 1rem; padding: 2rem; border-top: 5px solid #E9B44C; box-shadow: 0 10px 30px rgba(26,27,75,0.08);">
        <h1 style="margin: 0; color: #1A1B4B;">Launch Your School on Scholara</h1>
        <p style="color: #64748b; margin-top: 0.35rem;">Step {{ min($step, 3) }} of 3</p>

        @if($step === 1)
            <h3 style="color: #1A1B4B;">1. Proprietor Details</h3>
            <div style="display: grid; gap: 0.75rem;">
                <input type="text" wire:model="admin_name" placeholder="Full Name" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="email" wire:model="admin_email" placeholder="Email Address" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="text" wire:model="admin_phone" placeholder="Phone (+234...)" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="password" wire:model="admin_password" placeholder="Password (min 8 chars)" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
            </div>
            <button wire:click="nextStep" style="margin-top: 1.25rem; background: #1A1B4B; color: #fff; border: 0; padding: 0.7rem 1.25rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">Next: School Details &rarr;</button>
        @elseif($step === 2)
            <h3 style="color: #1A1B4B;">2. School Details</h3>
            <div style="display: grid; gap: 0.75rem;">
                <input type="text" wire:model.blur="school_name" placeholder="School Name" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="text" wire:model="school_slug" placeholder="Portal Slug (e.g. grace-academy)" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <select wire:model="school_type" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                    <option value="secondary">Secondary School</option>
                    <option value="primary">Primary School</option>
                    <option value="nursery">Nursery School</option>
                    <option value="university">University / College</option>
                    <option value="vocational">Vocational / Skills Academy</option>
                    <option value="islamic">Islamic / Madrasah</option>
                    <option value="montessori">Montessori School</option>
                    <option value="special_needs">Special Needs (IEP)</option>
                    <option value="mixed">Mixed School</option>
                </select>
                <input type="text" wire:model="school_address" placeholder="School Address" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="text" wire:model="school_phone" placeholder="School Phone" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
            </div>
            <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem;">
                <button wire:click="previousStep" style="background: #e2e8f0; color: #1A1B4B; border: 0; padding: 0.7rem 1.25rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">&larr; Back</button>
                <button wire:click="nextStep" style="background: #1A1B4B; color: #fff; border: 0; padding: 0.7rem 1.25rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">Next: Choose Plan &rarr;</button>
            </div>
        @elseif($step === 3)
            <h3 style="color: #1A1B4B;">3. Select Subscription Plan</h3>
            <div style="display: grid; gap: 0.75rem;">
                @foreach($plans as $plan)
                    <label style="display: flex; justify-content: space-between; padding: 0.9rem; border: 2px solid {{ $plan_id == $plan->id ? '#1A1B4B' : '#e2e8f0' }}; border-radius: 0.65rem; cursor: pointer;">
                        <div>
                            <input type="radio" wire:model="plan_id" value="{{ $plan->id }}">
                            <strong>{{ $plan->name }}</strong>
                            <div style="font-size: 0.8rem; color: #64748b;">Up to {{ $plan->max_students }} students &bull; {{ $plan->max_storage_mb }} MB storage</div>
                        </div>
                        <strong style="color: #1A1B4B;">{{ $plan->price_kobo === 0 ? 'Free (14 days)' : FeeService::formatKobo($plan->price_kobo) }}</strong>
                    </label>
                @endforeach
            </div>
            <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem;">
                <button wire:click="previousStep" style="background: #e2e8f0; color: #1A1B4B; border: 0; padding: 0.7rem 1.25rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer;">&larr; Back</button>
                <button wire:click="submit" style="background: #E9B44C; color: #1A1B4B; border: 0; padding: 0.7rem 1.25rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer;">Create School Account</button>
            </div>
        @else
            <div style="text-align: center; padding: 1.5rem 0;">
                <h2 style="color: #16a34a;">School Created Successfully!</h2>
                <p>Your dedicated portal is ready at:</p>
                <a href="{{ $completedPortalUrl }}" style="color: #1A1B4B; font-weight: 700;">{{ $completedPortalUrl }}</a>
            </div>
        @endif
    </div>
</div>
