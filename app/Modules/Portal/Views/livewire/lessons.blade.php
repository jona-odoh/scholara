<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Lessons</h1>

    @if($grouped->isEmpty())
        <div class="card empty">No published lessons available for your class yet.</div>
    @else
        <div style="display: grid; grid-template-columns: minmax(220px, 300px) 1fr; gap: 1.25rem;">
            <div class="card" style="height: fit-content;">
                @foreach($grouped as $subjectName => $subjectLessons)
                    <h3 style="font-size: 0.9rem; margin: 0.75rem 0 0.4rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.25rem;">{{ $subjectName }}</h3>
                    @foreach($subjectLessons as $lesson)
                        <button
                            type="button"
                            wire:click="selectLesson({{ $lesson->id }})"
                            style="display: block; width: 100%; text-align: left; padding: 0.5rem 0.65rem; margin-bottom: 0.3rem; border-radius: 0.5rem; border: 0; cursor: pointer; background: {{ $selectedLesson?->id === $lesson->id ? '#1A1B4B' : '#f8fafc' }}; color: {{ $selectedLesson?->id === $lesson->id ? '#fff' : '#0f172a' }}; font-size: 0.85rem;"
                        >
                            <div><strong>{{ $lesson->title }}</strong></div>
                            <div style="font-size: 0.72rem; opacity: 0.8;">{{ strtoupper($lesson->type) }} {{ $lesson->duration_minutes ? '• '.$lesson->duration_minutes.' min' : '' }}</div>
                        </button>
                    @endforeach
                @endforeach
            </div>

            <div class="card">
                @if($selectedLesson)
                    <span class="badge badge-info">{{ $selectedLesson->subject?->name }}</span>
                    <span class="badge badge-warning">{{ strtoupper($selectedLesson->type) }}</span>
                    <h2 style="margin-top: 0.6rem;">{{ $selectedLesson->title }}</h2>
                    <p style="color: #475569; white-space: pre-line;">{{ $selectedLesson->description }}</p>

                    @if($selectedLesson->type === 'video' && $selectedLesson->content_url)
                        @php
                            $embedUrl = preg_replace('/watch\?v=/', 'embed/', (string) $selectedLesson->content_url);
                        @endphp
                        <div style="margin-top: 1rem;">
                            <iframe src="{{ $embedUrl }}" style="width: 100%; height: 340px; border: 0; border-radius: 0.65rem;" allowfullscreen></iframe>
                        </div>
                    @elseif($selectedLesson->type === 'pdf' && $selectedLesson->content_path)
                        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 0.5rem;">
                            📄 PDF Resource: <strong>{{ basename($selectedLesson->content_path) }}</strong>
                        </div>
                    @elseif($selectedLesson->type === 'link' && $selectedLesson->content_url)
                        <a href="{{ $selectedLesson->content_url }}" target="_blank" rel="noopener" class="btn btn-primary">Open Resource Link &rarr;</a>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>
