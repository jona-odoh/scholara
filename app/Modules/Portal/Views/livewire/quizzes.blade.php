<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">CBT &amp; Quizzes</h1>

    @forelse($quizzes as $quiz)
        @php $attempt = $quiz->attempts->first(); @endphp
        <div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="margin: 0; font-size: 1.1rem;">{{ $quiz->title }}</h2>
                <div style="font-size: 0.82rem; color: #64748b; margin-top: 0.25rem;">
                    {{ $quiz->subject?->name }} &bull; {{ $quiz->questions_count }} Questions &bull; {{ $quiz->duration_minutes }} min &bull; Pass: {{ $quiz->pass_mark }}/{{ $quiz->total_marks }}
                </div>
            </div>
            <div>
                @if($attempt && $attempt->status !== 'in_progress')
                    <span class="badge badge-success">Score: {{ $attempt->score }} / {{ $attempt->total_marks }} ({{ ucfirst($attempt->status) }})</span>
                @else
                    <a href="{{ route('portal.quizzes.take', $quiz->id) }}" class="btn btn-gold">
                        {{ $attempt ? 'Resume Quiz' : 'Start Quiz' }}
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="card empty">No published quizzes available right now.</div>
    @endforelse
</div>
