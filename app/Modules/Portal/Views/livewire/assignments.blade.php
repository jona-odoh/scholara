<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Assignments</h1>

    @forelse($assignments as $assignment)
        @php
            $submission = $assignment->submissions->first();
            $isOverdue = now()->gt($assignment->due_date) && $submission === null;
            $isDueSoon = ! $isOverdue && $submission === null && now()->diffInHours($assignment->due_date, false) <= 48;
        @endphp
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h2 style="margin: 0; font-size: 1.1rem;">{{ $assignment->title }}</h2>
                    <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.2rem;">
                        {{ $assignment->subject?->name }} &bull; Due {{ $assignment->due_date?->format('M d, Y H:i') }} &bull; Max {{ $assignment->max_score }} pts
                    </div>
                </div>
                <div>
                    @if($submission && $submission->status === 'graded')
                        <span class="badge badge-success">Graded: {{ $submission->score }} / {{ $assignment->max_score }}</span>
                    @elseif($submission)
                        <span class="badge {{ $submission->status === 'late' ? 'badge-danger' : 'badge-info' }}">
                            {{ ucfirst($submission->status) }}
                        </span>
                    @elseif($isOverdue)
                        <span class="badge badge-danger">Overdue</span>
                    @elseif($isDueSoon)
                        <span class="badge badge-warning">Due Soon</span>
                    @else
                        <span class="badge badge-gray">Pending</span>
                    @endif
                </div>
            </div>

            <p style="color: #334155; margin: 0.75rem 0;">{{ $assignment->instructions }}</p>

            @if($submission && $submission->status === 'graded' && $submission->feedback)
                <div style="background: #ecfdf5; border-left: 3px solid #16a34a; padding: 0.75rem; border-radius: 0.4rem; font-size: 0.875rem;">
                    <strong>Teacher Feedback:</strong> {{ $submission->feedback }}
                </div>
            @elseif(! $submission || $submission->status !== 'graded')
                <form wire:submit="submitWork({{ $assignment->id }})" style="margin-top: 0.75rem; display: grid; gap: 0.6rem;">
                    <textarea wire:model="textAnswers.{{ $assignment->id }}" rows="2" placeholder="Write your answer here..." style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"></textarea>
                    <input type="file" wire:model="files.{{ $assignment->id }}">
                    <div>
                        <button type="submit" class="btn btn-primary">{{ $submission ? 'Resubmit Work' : 'Submit Assignment' }}</button>
                    </div>
                </form>
            @endif
        </div>
    @empty
        <div class="card empty">
            <h3 style="margin-top: 0;">No assignments due 🎉</h3>
            <p>You're all caught up on your class assignments.</p>
        </div>
    @endforelse
</div>
