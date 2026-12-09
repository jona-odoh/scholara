<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Academic Results</h1>

    @forelse($termReports as $entry)
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <h2 style="margin: 0; font-size: 1.15rem;">{{ $entry['term']->name }}</h2>
                @if($entry['report_card'])
                    <a href="{{ route('portal.report-card.download', $entry['report_card']->id) }}" class="btn btn-primary">
                        Download Report Card PDF
                    </a>
                @endif
            </div>

            @if($entry['results']->isEmpty())
                <div class="empty">Results not yet published for {{ $entry['term']->name }}.</div>
            @else
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>CA1</th>
                                <th>CA2</th>
                                <th>Exam</th>
                                <th>Total</th>
                                <th>Grade</th>
                                <th>Position</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($entry['results'] as $row)
                                <tr>
                                    <td>{{ $row->subject?->name }}</td>
                                    <td>{{ $row->ca1 ?? '—' }}</td>
                                    <td>{{ $row->ca2 ?? '—' }}</td>
                                    <td>{{ $row->exam ?? '—' }}</td>
                                    <td><strong>{{ $row->total }}</strong></td>
                                    <td><span class="badge {{ in_array($row->grade, ['A', 'B']) ? 'badge-success' : 'badge-warning' }}">{{ $row->grade }}</span></td>
                                    <td>{{ $row->position ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($entry['report_card'])
                    <div style="margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 1.25rem; font-size: 0.875rem; color: #334155;">
                        <div><strong>Average:</strong> {{ $entry['report_card']->average }}%</div>
                        <div><strong>Position in Class:</strong> {{ $entry['report_card']->position }} / {{ $entry['report_card']->total_students }}</div>
                        <div><strong>Attendance:</strong> {{ $entry['report_card']->attendance_percentage }}%</div>
                    </div>
                @endif
            @endif
        </div>
    @empty
        <div class="card empty">No academic terms found.</div>
    @endforelse
</div>
