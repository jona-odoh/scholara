@php
    use App\Modules\Finance\Services\FeeService;
@endphp
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
        <x-filament::section>
            <div style="font-size: 0.75rem; opacity: 0.7; text-transform: uppercase;">MRR</div>
            <div style="font-size: 1.5rem; font-weight: 700;">{{ FeeService::formatKobo($analytics['mrr_kobo']) }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size: 0.75rem; opacity: 0.7; text-transform: uppercase;">ARR</div>
            <div style="font-size: 1.5rem; font-weight: 700;">{{ FeeService::formatKobo($analytics['arr_kobo']) }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size: 0.75rem; opacity: 0.7; text-transform: uppercase;">Active Schools</div>
            <div style="font-size: 1.5rem; font-weight: 700;">{{ $analytics['active_schools'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size: 0.75rem; opacity: 0.7; text-transform: uppercase;">Trialing / Past Due</div>
            <div style="font-size: 1.5rem; font-weight: 700;">{{ $analytics['trialing'] }} / {{ $analytics['past_due'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size: 0.75rem; opacity: 0.7; text-transform: uppercase;">Revenue This Month</div>
            <div style="font-size: 1.5rem; font-weight: 700;">{{ FeeService::formatKobo($analytics['revenue_this_month_kobo']) }}</div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Recent Subscriptions</x-slot>
        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr>
                    <th style="padding: 0.6rem; text-align: left; border-bottom: 1px solid rgba(148,163,184,0.3);">School</th>
                    <th style="padding: 0.6rem; text-align: left; border-bottom: 1px solid rgba(148,163,184,0.3);">Plan</th>
                    <th style="padding: 0.6rem; text-align: left; border-bottom: 1px solid rgba(148,163,184,0.3);">Status</th>
                    <th style="padding: 0.6rem; text-align: left; border-bottom: 1px solid rgba(148,163,184,0.3);">Ends At</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentSubscriptions as $sub)
                    <tr>
                        <td style="padding: 0.6rem; border-bottom: 1px solid rgba(148,163,184,0.2); font-weight: 600;">{{ $sub->school?->name }}</td>
                        <td style="padding: 0.6rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ $sub->plan?->name }}</td>
                        <td style="padding: 0.6rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ ucfirst($sub->status) }}</td>
                        <td style="padding: 0.6rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ $sub->ends_at?->format('M d, Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
