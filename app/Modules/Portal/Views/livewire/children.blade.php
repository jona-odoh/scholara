<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">My Children</h1>

    <div class="kpi-grid">
        @forelse($children as $item)
            @php $s = $item['student']; @endphp
            <div class="card" style="margin-bottom: 0; border: {{ $activeChild?->id === $s->id ? '2px solid #E9B44C' : '1px solid #e2e8f0' }};">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem;">{{ $s->full_name }}</h3>
                        <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.2rem;">
                            {{ $s->admission_no }} &bull; {{ $s->schoolClass?->display_name ?? 'Class' }}
                        </div>
                    </div>
                    @if($activeChild?->id === $s->id)
                        <span class="badge badge-warning">Active</span>
                    @endif
                </div>

                <div style="display: flex; gap: 1rem; margin: 1rem 0; font-size: 0.85rem;">
                    <div><strong>Attendance:</strong> {{ $item['attendance_percentage'] }}%</div>
                    <div><strong>Average:</strong> {{ $item['average'] !== null ? $item['average'].'%' : '—' }}</div>
                </div>

                <button type="button" wire:click="selectChild({{ $s->id }})" class="btn btn-primary">
                    View Dashboard
                </button>
            </div>
        @empty
            <div class="card empty">No linked children found for your account.</div>
        @endforelse
    </div>
</div>
