<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Attendance Record</h1>

    <div class="card" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <select wire:model.live="termId" style="padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                @foreach($terms as $term)
                    <option value="{{ $term->id }}">{{ $term->name }}</option>
                @endforeach
            </select>
            <input type="month" wire:model.live="month" style="padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
        </div>
        <div style="min-width: 180px;">
            <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Attendance Rate: {{ $percentage }}%</div>
            <div style="height: 10px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 0.3rem;">
                <div style="height: 100%; width: {{ min(100, $percentage) }}%; background: {{ $percentage >= 75 ? '#16a34a' : '#dc2626' }};"></div>
            </div>
        </div>
    </div>

    <div class="card" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Class</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td>{{ $rec->date?->format('M d, Y') }}</td>
                        <td>
                            <span class="badge {{ match($rec->status) { 'present' => 'badge-success', 'absent' => 'badge-danger', 'late' => 'badge-warning', default => 'badge-info' } }}">
                                {{ ucfirst($rec->status) }}
                            </span>
                        </td>
                        <td>{{ $rec->schoolClass?->display_name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="empty">No attendance records for the selected period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
