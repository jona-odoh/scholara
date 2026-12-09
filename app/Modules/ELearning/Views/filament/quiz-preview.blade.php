<div style="font-size: 0.9rem; line-height: 1.5;">
    <p><strong>Duration:</strong> {{ $quiz->duration_minutes }} min | <strong>Total Marks:</strong> {{ $quiz->total_marks }} | <strong>Pass Mark:</strong> {{ $quiz->pass_mark }}</p>
    <ol style="padding-left: 1.25rem; margin-top: 0.75rem;">
        @forelse($quiz->questions as $q)
            <li style="margin-bottom: 0.75rem;">
                <div><strong>{{ $q->question_text }}</strong> ({{ $q->marks }} mk)</div>
                @if(is_array($q->options))
                    <ul style="list-style: none; padding-left: 0.75rem; margin-top: 0.25rem;">
                        @foreach($q->options as $key => $opt)
                            <li>{{ $key }}: {{ $opt }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @empty
            <li>No questions added yet.</li>
        @endforelse
    </ol>
</div>
