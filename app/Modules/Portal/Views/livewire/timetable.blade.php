<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Weekly Timetable</h1>
    @if($child)
        <p style="color: #64748b; margin-top: -0.4rem;">
            {{ $child->schoolClass?->display_name ?? 'Unassigned Class' }}
            @if($term)
                &bull; {{ $term->name }}
            @endif
        </p>
    @endif

    <div class="kpi-grid">
        @foreach($days as $dayKey => $dayLabel)
            <div class="card" style="margin-bottom: 0;">
                <h3 style="margin-top: 0; font-size: 1rem; border-bottom: 2px solid #E9B44C; padding-bottom: 0.4rem;">{{ $dayLabel }}</h3>
                @forelse($grouped[$dayKey] ?? [] as $slot)
                    <div style="padding: 0.55rem 0; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem;">
                        <div style="font-weight: 700; color: #1A1B4B;">{{ $slot->subject?->name }}</div>
                        <div style="color: #64748b; font-size: 0.78rem;">
                            {{ substr((string) $slot->start_time, 0, 5) }} - {{ substr((string) $slot->end_time, 0, 5) }}
                            @if($slot->teacher)
                                &bull; {{ $slot->teacher->name }}
                            @endif
                            @if($slot->room)
                                &bull; {{ $slot->room }}
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="font-size: 0.8rem; color: #94a3b8; padding: 0.5rem 0;">No periods scheduled.</div>
                @endforelse
            </div>
        @endforeach
    </div>
</div>
