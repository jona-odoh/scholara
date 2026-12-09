<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">School Announcements</h1>

    @forelse($announcements as $ann)
        <div class="card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                <h2 style="margin: 0; font-size: 1.1rem;">{{ $ann->title }}</h2>
                <div style="display: flex; gap: 0.4rem;">
                    @if($ann->is_pinned)
                        <span class="badge badge-warning">Pinned</span>
                    @endif
                    <span class="badge badge-info">{{ str($ann->audience)->replace('_', ' ')->title() }}</span>
                </div>
            </div>
            <p style="color: #334155; margin: 0.75rem 0;">{{ $ann->body }}</p>
            <div style="font-size: 0.78rem; color: #64748b;">
                Published {{ $ann->published_at?->format('M d, Y H:i') }}
            </div>
        </div>
    @empty
        <div class="card empty">No announcements available right now.</div>
    @endforelse
</div>
