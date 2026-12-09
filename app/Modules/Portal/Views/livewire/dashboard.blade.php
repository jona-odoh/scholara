<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">
        Welcome, {{ $user->name }}
    </h1>
    @if($child)
        <p style="color: #64748b; margin-top: -0.4rem; margin-bottom: 1.25rem;">
            Viewing: <strong>{{ $child->full_name }}</strong> ({{ $child->admission_no }} &bull; {{ $child->schoolClass?->display_name ?? 'Class' }})
        </p>
    @endif

    <div class="kpi-grid">
        @if($isParent)
            <div class="kpi {{ $data['fee_balance_kobo'] > 0 ? 'danger' : 'success' }}">
                <div class="kpi-label">Fee Balance</div>
                <div class="kpi-value">{{ \App\Modules\Finance\Services\FeeService::formatKobo($data['fee_balance_kobo']) }}</div>
            </div>
        @endif

        <div class="kpi success">
            <div class="kpi-label">Attendance</div>
            <div class="kpi-value">{{ $data['attendance_percentage'] }}%</div>
        </div>

        <div class="kpi gold">
            <div class="kpi-label">Term Average</div>
            <div class="kpi-value">{{ $data['average_score'] !== null ? $data['average_score'].'%' : 'Pending' }}</div>
        </div>

        <div class="kpi">
            <div class="kpi-label">Assignments Due</div>
            <div class="kpi-value">
                <a href="{{ route('portal.assignments') }}">{{ $data['assignments_due'] ?? 0 }}</a>
            </div>
        </div>

        <div class="kpi">
            <div class="kpi-label">Unread Alerts</div>
            <div class="kpi-value">{{ $data['unread_notifications'] }}</div>
        </div>
    </div>

    @if(! $isParent)
        <div class="card">
            <h2 style="margin-top: 0; font-size: 1.1rem;">Today's Timetable ({{ now()->format('l') }})</h2>
            @forelse($data['today_timetable'] as $slot)
                <div style="display: flex; justify-content: space-between; padding: 0.6rem 0; border-bottom: 1px solid #e2e8f0;">
                    <div>
                        <strong>Period {{ $slot->period }}: {{ $slot->subject?->name }}</strong>
                        <div style="font-size: 0.8rem; color: #64748b;">{{ $slot->teacher?->name }} &bull; {{ $slot->room ?? 'Classroom' }}</div>
                    </div>
                    <span class="badge badge-info">{{ substr((string) $slot->starts_at, 0, 5) }} - {{ substr((string) $slot->ends_at, 0, 5) }}</span>
                </div>
            @empty
                <div class="empty">No classes scheduled for today 🎉</div>
            @endforelse
        </div>
    @endif

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
            <h2 style="margin: 0; font-size: 1.1rem;">Recent Announcements</h2>
            <a href="{{ route('portal.announcements') }}" style="font-size: 0.85rem; color: #1A1B4B; font-weight: 600;">View all &rarr;</a>
        </div>
        @forelse($data['announcements'] as $ann)
            <div style="padding: 0.75rem 0; border-bottom: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    @if($ann->is_pinned)
                        <span class="badge badge-warning">Pinned</span>
                    @endif
                    <strong>{{ $ann->title }}</strong>
                </div>
                <p style="margin: 0.35rem 0 0; font-size: 0.875rem; color: #475569;">{{ \Illuminate\Support\Str::limit($ann->body, 140) }}</p>
            </div>
        @empty
            <div class="empty">No announcements yet.</div>
        @endforelse
    </div>
</div>
