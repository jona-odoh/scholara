@php
    use App\Modules\Finance\Services\FeeService;
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <div style="max-width: 320px; margin-bottom: 1.25rem;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Select School Group</label>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="groupId">
                    <option value="">— Select Group —</option>
                    @foreach($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        @if($report)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.3);">
                    <div style="font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">Total Students</div>
                    <div style="font-size: 1.5rem; font-weight: 700;">{{ number_format($report['total_students']) }}</div>
                </div>
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.3);">
                    <div style="font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">Total Revenue</div>
                    <div style="font-size: 1.5rem; font-weight: 700;">{{ FeeService::formatKobo($report['total_revenue_kobo']) }}</div>
                </div>
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.3);">
                    <div style="font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">Outstanding Fees</div>
                    <div style="font-size: 1.5rem; font-weight: 700;">{{ FeeService::formatKobo($report['outstanding_fees_kobo']) }}</div>
                </div>
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.3);">
                    <div style="font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">Avg Attendance</div>
                    <div style="font-size: 1.5rem; font-weight: 700;">{{ $report['attendance_avg'] }}%</div>
                </div>
                <div style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.3);">
                    <div style="font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">Top Branch</div>
                    <div style="font-size: 1.15rem; font-weight: 700;">{{ $report['top_branch'] ?? '—' }}</div>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr>
                            <th style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.3); text-align: left;">Branch</th>
                            <th style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.3); text-align: left;">Students</th>
                            <th style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.3); text-align: left;">Revenue</th>
                            <th style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.3); text-align: left;">Attendance</th>
                            <th style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.3); text-align: left;">Avg Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['branches'] as $branch)
                            <tr>
                                <td style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2); font-weight: 600;">
                                    {{ $branch['name'] }} ({{ $branch['branch_code'] }})
                                </td>
                                <td style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ $branch['total_students'] }}</td>
                                <td style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ FeeService::formatKobo($branch['revenue_kobo']) }}</td>
                                <td style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ $branch['attendance_today'] }}%</td>
                                <td style="padding: 0.65rem; border-bottom: 1px solid rgba(148,163,184,0.2);">{{ $branch['avg_score'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="opacity: 0.7;">No school group selected.</div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
