<div wire:poll.5s="tickTimer">
    <div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; border-left: 4px solid #E9B44C;">
        <div>
            <h1 style="margin: 0; font-size: 1.35rem;">{{ $quiz->title }}</h1>
            <div style="font-size: 0.85rem; color: #64748b;">{{ $quiz->subject?->name }} &bull; Total Marks: {{ $totalMarks }}</div>
        </div>
        @if(! $isCompleted)
            <div style="font-family: 'Sora', monospace; font-size: 1.25rem; font-weight: 700; color: {{ $remainingSeconds <= 60 ? '#dc2626' : '#1A1B4B' }};">
                ⏱ {{ sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) }}
            </div>
        @endif
    </div>

    @if($isCompleted)
        <div class="card" style="text-align: center; padding: 2rem;">
            <span class="badge {{ $attemptStatus === 'timeout' ? 'badge-warning' : 'badge-success' }}">
                {{ strtoupper($attemptStatus) }}
            </span>
            <h2 style="margin-top: 0.75rem;">Your Score: {{ $finalScore ?? 0 }} / {{ $totalMarks }}</h2>
            <p style="color: #64748b;">Your quiz attempt has been recorded.</p>
            <a href="{{ route('portal.quizzes') }}" class="btn btn-primary">Back to Quizzes</a>
        </div>
    @else
        <form wire:submit="submitQuiz">
            @foreach($quiz->questions as $idx => $question)
                <div class="card">
                    <div style="font-weight: 700; color: #1A1B4B; margin-bottom: 0.65rem;">
                        Q{{ $idx + 1 }}. {{ $question->question_text }}
                        <span style="font-size: 0.78rem; color: #64748b; font-weight: 500;">({{ $question->marks }} mk)</span>
                    </div>

                    @if($question->type === 'mcq' && is_array($question->options))
                        <div style="display: grid; gap: 0.45rem;">
                            @foreach($question->options as $key => $label)
                                <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.75rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; cursor: pointer;">
                                    <input type="radio" wire:model="answers.{{ $question->id }}" value="{{ $key }}">
                                    <span><strong>{{ $key }}.</strong> {{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($question->type === 'true_false')
                        <div style="display: flex; gap: 1rem;">
                            <label><input type="radio" wire:model="answers.{{ $question->id }}" value="true"> True</label>
                            <label><input type="radio" wire:model="answers.{{ $question->id }}" value="false"> False</label>
                        </div>
                    @else
                        <textarea wire:model="answers.{{ $question->id }}" rows="2" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"></textarea>
                    @endif
                </div>
            @endforeach

            <button type="submit" class="btn btn-primary" style="padding: 0.8rem 1.75rem;">Submit Quiz</button>
        </form>
    @endif
</div>
