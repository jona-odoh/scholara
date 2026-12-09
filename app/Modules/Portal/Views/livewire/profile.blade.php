<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">My Profile</h1>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Account Details</h2>
        <p><strong>Name:</strong> {{ $user->name }}</p>
        <p><strong>Email:</strong> {{ $user->email }}</p>
        <p><strong>Phone:</strong> {{ $user->phone ?? '—' }}</p>

        @if($isParent)
            <h3 style="font-size: 0.95rem; margin-top: 1.25rem;">Linked Children</h3>
            <ul>
                @foreach($children as $child)
                    <li>{{ $child->full_name }} ({{ $child->admission_no }} &bull; {{ $child->schoolClass?->display_name ?? 'Class' }})</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.05rem;">Change Password</h2>
        <form wire:submit="updatePassword" style="display: grid; gap: 0.75rem; max-width: 420px;">
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Current Password</label>
                <input type="password" wire:model="currentPassword" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                @error('currentPassword') <div style="color: #dc2626; font-size: 0.8rem;">{{ $message }}</div> @enderror
            </div>
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">New Password</label>
                <input type="password" wire:model="newPassword" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                @error('newPassword') <div style="color: #dc2626; font-size: 0.8rem;">{{ $message }}</div> @enderror
            </div>
            <div>
                <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Confirm New Password</label>
                <input type="password" wire:model="newPasswordConfirmation" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Update Password</button>
            </div>
        </form>
    </div>
</div>
