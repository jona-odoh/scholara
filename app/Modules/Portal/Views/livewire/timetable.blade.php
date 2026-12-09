<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Weekly Timetable</h1>
    @if($term)
        <p style="color: #64748b; margin-top: -0.4rem;">{{ $child?->schoolClass?->display_name }} &bull; {{ $term->name }}</p>
    @endif

    <div class="kpi-grid">
        @foreach($days as $day)
            <div class="card" style="margin-bottom: 0;">
                <h3 style="margin-top: 0; font-size: 1rem; border-bottom: 2px solid #E9B44C; padding-bottom: 0.4rem;">{{ $day }}</h3>
                @forelse($grouped[$day] ?? [] as $slot)
                    <div style="padding: 0.55rem 0; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem;">
                        <div style="font-weight: 700; color: #1A1B4B;">P{{ $slot->period }}: {{ $slot->subject?->name }}</div>
                        <div style="color: #64748b; font-size: 0.78rem;">
                            {{ substr((string) $slot->starts_at, 0, 5) }} - {{ substr((string) $slot->ends_at, 0, 5) }} &bull; {{ $slot->teacher?->name }}
                        </div>
                    </div>
                @empty
                    <div style="font-size: 0.8rem; color: #94a3b8; padding: 0.5rem 0;">No periods scheduled.</div>
                @endforelse
            </div>
        @endforeach
    </div>
</div>
