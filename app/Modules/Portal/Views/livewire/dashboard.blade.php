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

        @php $uType = $data['universal_widget']['school_type'] ?? 'secondary'; @endphp
        @if(! in_array($uType, ['montessori', 'special_needs'], true))
            <div class="kpi gold">
                <div class="kpi-label">{{ $uType === 'university' ? 'CGPA' : ($uType === 'vocational' ? 'Competency' : 'Term Average') }}</div>
                <div class="kpi-value">
                    @if($uType === 'university')
                        {{ number_format((float) ($data['universal_widget']['cgpa'] ?? 0), 2) }} / 5.0
                    @elseif($uType === 'vocational')
                        {{ $data['universal_widget']['competency_rate'] ?? 0 }}%
                    @else
                        {{ $data['average_score'] !== null ? $data['average_score'].'%' : 'Pending' }}
                    @endif
                </div>
            </div>
        @endif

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

    @if(! empty($data['universal_widget']))
        @php $uw = $data['universal_widget']; @endphp
        @if(($uw['school_type'] ?? '') === 'montessori' && ! empty($uw['montessori']))
            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.1rem;">Montessori Observation Progress ({{ $uw['montessori']['overall_percentage'] }}% Mastered)</h2>
                @foreach($uw['montessori']['areas'] as $area)
                    <div style="margin-bottom: 0.65rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 600;">
                            <span>{{ $area['label'] }}</span>
                            <span>Mastered {{ $area['mastered'] }}/{{ $area['total'] }} activities ({{ $area['percentage'] }}%)</span>
                        </div>
                        <div style="height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 0.25rem;">
                            <div style="height: 100%; width: {{ $area['percentage'] }}%; background: #1A1B4B;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif(($uw['school_type'] ?? '') === 'islamic' && ! empty($uw['quran']))
            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.1rem;">Quran Memorization Progress</h2>
                <div style="display: flex; justify-content: space-between; font-size: 0.9rem; font-weight: 600;">
                    <span>{{ $uw['quran']['memorized_surahs'] }} / {{ $uw['quran']['total_surahs'] }} Surahs Memorized</span>
                    <span>{{ $uw['quran']['percentage'] }}%</span>
                </div>
                <div style="height: 10px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 0.4rem;">
                    <div style="height: 100%; width: {{ $uw['quran']['percentage'] }}%; background: #16a34a;"></div>
                </div>
            </div>
        @elseif(($uw['school_type'] ?? '') === 'special_needs' && ! empty($uw['iep']))
            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.1rem;">IEP Goals Progress ({{ $uw['iep']['overall_percentage'] }}% Overall)</h2>
                @forelse($uw['iep']['goals'] as $goal)
                    <div style="margin-bottom: 0.65rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 600;">
                            <span>{{ $goal->goal_title }}</span>
                            <span>{{ $goal->current_percentage }}% / {{ $goal->target_percentage }}%</span>
                        </div>
                        <div style="height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 0.25rem;">
                            <div style="height: 100%; width: {{ $goal->current_percentage }}%; background: #E9B44C;"></div>
                        </div>
                    </div>
                @empty
                    <div class="empty">No active IEP goals recorded yet.</div>
                @endforelse
            </div>
        @elseif(($uw['school_type'] ?? '') === 'university')
            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.1rem;">University Academic Standing</h2>
                <p style="margin: 0; font-size: 0.9rem;">
                    Enrolled Courses: <strong>{{ $uw['courses_count'] ?? 0 }}</strong> &bull;
                    Semester GPA: <strong>{{ number_format((float) ($uw['gpa'] ?? 0), 2) }}</strong> &bull;
                    CGPA: <strong>{{ number_format((float) ($uw['cgpa'] ?? 0), 2) }} / 5.00</strong>
                </p>
            </div>
        @endif
    @endif

    @if(! empty($data['ai_widget']) && $child)
        <div class="card" style="border-left: 4px solid #E9B44C;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span class="badge badge-info">AI Suggestion</span>
                @if($isParent)
                    <span class="badge {{ $data['ai_widget']['is_at_risk'] ? 'badge-warning' : 'badge-success' }}">
                        Risk: {{ $data['ai_widget']['risk_level'] }}
                    </span>
                @endif
            </div>
            @if($isParent)
                <h3 style="margin: 0.6rem 0 0.25rem; font-size: 1rem;">Insight for {{ $child->full_name }}</h3>
                <p style="margin: 0; font-size: 0.9rem; color: #334155;">{{ $data['ai_widget']['remark'] }}</p>
            @else
                <h3 style="margin: 0.6rem 0 0.25rem; font-size: 1rem;">Recommended Focus</h3>
                @if($data['ai_widget']['weakest_subject'])
                    <p style="margin: 0; font-size: 0.9rem; color: #334155;">
                        Your Weakest Subject: <strong>{{ $data['ai_widget']['weakest_subject'] }}</strong>
                        @if($data['ai_widget']['suggested_lesson'])
                            &mdash; Try Lesson: <a href="{{ route('portal.lessons') }}" style="color: #1A1B4B; font-weight: 700; text-decoration: underline;">{{ $data['ai_widget']['suggested_lesson']['title'] }}</a>
                        @else
                            &mdash; <a href="{{ route('portal.lessons') }}" style="color: #1A1B4B; font-weight: 700; text-decoration: underline;">Browse Revision Lessons</a>
                        @endif
                    </p>
                @else
                    <p style="margin: 0; font-size: 0.9rem; color: #334155;">{{ $data['ai_widget']['remark'] }}</p>
                @endif
            @endif
        </div>
    @endif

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
