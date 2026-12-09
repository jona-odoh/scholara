<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Messages</h1>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Compose Message to Teacher</h2>
        <form wire:submit="sendMessage" style="display: grid; gap: 0.75rem;">
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Teacher</label>
                <select wire:model="receiverId" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                    <option value="">Select Teacher</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Subject</label>
                <input type="text" wire:model="subject" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
            </div>
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Message</label>
                <textarea wire:model="body" rows="3" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"></textarea>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Send Message</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Inbox</h2>
        @forelse($messages as $msg)
            <div style="padding: 1rem 0; border-bottom: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                    <strong>{{ $msg->subject ?? '(No subject)' }}</strong>
                    <span style="color: #64748b;">{{ $msg->created_at?->diffForHumans() }}</span>
                </div>
                <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                    From: {{ $msg->sender?->name }} &rarr; To: {{ $msg->receiver?->name }}
                </div>
                <p style="margin: 0.5rem 0;">{{ $msg->body }}</p>

                @foreach($msg->replies as $reply)
                    <div style="margin-left: 1rem; padding: 0.5rem 0.75rem; background: #f8fafc; border-left: 3px solid #E9B44C; margin-bottom: 0.4rem; font-size: 0.85rem;">
                        <strong>{{ $reply->sender?->name }}:</strong> {{ $reply->body }}
                    </div>
                @endforeach

                <form wire:submit="sendReply({{ $msg->id }})" style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <input type="text" wire:model="replyBodies.{{ $msg->id }}" placeholder="Write a reply..." style="flex: 1; padding: 0.45rem 0.7rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                    <button type="submit" class="btn btn-outline">Reply</button>
                </form>
            </div>
        @empty
            <div class="empty">No messages yet.</div>
        @endforelse
    </div>
</div>
