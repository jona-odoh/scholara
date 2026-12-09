@php
    $portalContext = app(\App\Modules\Portal\Services\PortalContextService::class);
    $portalUser = auth()->user();
    $portalChildren = $portalUser ? $portalContext->getAccessibleChildren($portalUser) : collect();
    $activeChild = $portalUser ? $portalContext->getActiveChild($portalUser) : null;
    $isParent = $portalUser && $portalContext->isParent($portalUser);
    $unreadNotifications = $portalUser
        ? \App\Modules\Communication\Models\AppNotification::query()
            ->forSchool((int) $portalUser->school_id)
            ->where('user_id', $portalUser->id)
            ->where('is_read', false)
            ->latest()
            ->limit(5)
            ->get()
        : collect();
    $portalSchool = $portalUser?->school;
    $portalLocale = $portalSchool?->locale ?? 'en';
    $isRtl = $portalLocale === 'ar';
    $primaryColor = $portalSchool?->branding['primary_color'] ?? '#1A1B4B';
    $secondaryColor = $portalSchool?->branding['secondary_color'] ?? '#E9B44C';
@endphp
<!DOCTYPE html>
<html lang="{{ $portalLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Scholara Portal' }} — Scholara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        :root { --indigo: {{ $primaryColor }}; --gold: {{ $secondaryColor }}; --bg: #F8F7FF; --card: #ffffff; --text: #0f172a; --muted: #64748b; --border: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); padding-bottom: 4.5rem; }
        h1, h2, h3 { font-family: 'Sora', sans-serif; color: var(--indigo); }
        a { color: inherit; text-decoration: none; }
        .topbar { position: sticky; top: 0; z-index: 30; background: var(--indigo); color: #fff; border-bottom: 3px solid var(--gold); padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; }
        .brand { font-family: 'Sora', sans-serif; font-weight: 700; font-size: 1.15rem; display: flex; align-items: center; gap: 0.4rem; }
        .brand span { color: var(--gold); }
        .topbar-right { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
        .child-select { background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(233,180,76,0.5); border-radius: 0.5rem; padding: 0.4rem 0.65rem; font-size: 0.85rem; }
        .child-select option { color: #0f172a; background: #fff; }
        .bell { position: relative; display: inline-flex; align-items: center; gap: 0.3rem; background: rgba(255,255,255,0.12); padding: 0.4rem 0.65rem; border-radius: 999px; font-size: 0.8rem; cursor: pointer; }
        .bell-badge { background: #ef4444; color: #fff; border-radius: 999px; padding: 0.1rem 0.4rem; font-size: 0.7rem; font-weight: 700; }
        .shell { max-width: 1180px; margin: 0 auto; display: grid; grid-template-columns: 220px 1fr; gap: 1.5rem; padding: 1.5rem 1rem; }
        .sidebar { background: var(--card); border: 1px solid var(--border); border-radius: 0.9rem; padding: 1rem; height: fit-content; }
        .nav-link { display: flex; align-items: center; gap: 0.6rem; padding: 0.65rem 0.85rem; border-radius: 0.6rem; font-size: 0.9rem; font-weight: 500; color: #334155; margin-bottom: 0.25rem; }
        .nav-link:hover, .nav-link.active { background: var(--indigo); color: #fff; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 0.9rem; padding: 1.25rem; box-shadow: 0 4px 14px rgba(26,27,75,0.04); margin-bottom: 1.25rem; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .kpi { background: var(--card); border: 1px solid var(--border); border-left: 4px solid var(--indigo); border-radius: 0.85rem; padding: 1rem 1.15rem; }
        .kpi.danger { border-left-color: #dc2626; }
        .kpi.gold { border-left-color: var(--gold); }
        .kpi.success { border-left-color: #16a34a; }
        .kpi-label { font-size: 0.78rem; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi-value { font-family: 'Sora', sans-serif; font-size: 1.45rem; font-weight: 700; margin-top: 0.35rem; color: var(--indigo); }
        .kpi.danger .kpi-value { color: #dc2626; }
        .badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-gray { background: #f1f5f9; color: #475569; }
        .btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.55rem 1rem; border-radius: 0.55rem; border: 0; font-weight: 600; font-size: 0.875rem; cursor: pointer; }
        .btn-primary { background: var(--indigo); color: #fff; }
        .btn-gold { background: var(--gold); color: var(--indigo); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--indigo); }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        th, td { padding: 0.7rem 0.75rem; border-bottom: 1px solid var(--border); text-align: left; }
        th { background: #f8fafc; color: var(--indigo); font-weight: 600; }
        .empty { text-align: center; padding: 2rem 1rem; color: var(--muted); }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.85rem 1rem; border-radius: 0.65rem; margin-bottom: 1rem; }
        .alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.85rem 1rem; border-radius: 0.65rem; margin-bottom: 1rem; }
        .bottom-nav { display: none; position: fixed; bottom: 0; left: 0; right: 0; background: var(--indigo); color: #fff; border-top: 2px solid var(--gold); z-index: 40; justify-content: space-around; padding: 0.5rem 0.25rem; }
        .bottom-nav a { display: flex; flex-direction: column; align-items: center; font-size: 0.7rem; color: #cbd5e1; padding: 0.2rem 0.5rem; }
        .bottom-nav a.active { color: var(--gold); font-weight: 700; }
        @media (max-width: 820px) {
            .shell { grid-template-columns: 1fr; padding: 1rem 0.75rem; }
            .sidebar { display: none; }
            .bottom-nav { display: flex; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="{{ route('portal.dashboard') }}" class="brand">
            Scholara <span>Portal</span>
        </a>

        <div class="topbar-right">
            @if($isParent && $portalChildren->count() > 1)
                <select class="child-select" onchange="if(this.value) window.location.href = this.value">
                    @foreach($portalChildren as $child)
                        <option value="{{ route('portal.children.switch', $child->id) }}" @selected($activeChild?->id === $child->id)>
                            {{ $child->full_name }} ({{ $child->schoolClass?->display_name ?? 'Class' }})
                        </option>
                    @endforeach
                </select>
            @elseif($activeChild)
                <span style="font-size: 0.85rem; color: var(--gold); font-weight: 600;">{{ $activeChild->full_name }}</span>
            @endif

            <details style="position: relative;">
                <summary class="bell" style="list-style: none;">
                    🔔
                    @if($unreadNotifications->count() > 0)
                        <span class="bell-badge">{{ $unreadNotifications->count() }}</span>
                    @endif
                </summary>
                <div style="position: absolute; right: 0; top: 2.4rem; width: 290px; background: #fff; color: #0f172a; border: 1px solid var(--border); border-radius: 0.75rem; box-shadow: 0 12px 30px rgba(0,0,0,0.15); padding: 0.75rem; z-index: 50;">
                    <div style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.5rem; color: var(--indigo);">Notifications</div>
                    @forelse($unreadNotifications as $notif)
                        <div style="padding: 0.5rem 0; border-bottom: 1px solid var(--border); font-size: 0.8rem;">
                            <div style="font-weight: 600;">{{ $notif->title }}</div>
                            <div style="color: var(--muted);">{{ \Illuminate\Support\Str::limit($notif->body, 80) }}</div>
                            <form method="POST" action="{{ route('portal.notifications.read', $notif->id) }}" style="margin-top: 0.25rem;">
                                @csrf
                                <button type="submit" style="background: none; border: 0; color: var(--indigo); font-weight: 600; font-size: 0.75rem; cursor: pointer; padding: 0;">Mark read</button>
                            </form>
                        </div>
                    @empty
                        <div style="font-size: 0.8rem; color: var(--muted);">You're all caught up!</div>
                    @endforelse
                </div>
            </details>

            <form method="POST" action="{{ route('portal.logout') }}" style="margin: 0;">
                @csrf
                <button type="submit" style="background: rgba(255,255,255,0.14); color: #fff; border: 0; border-radius: 0.5rem; padding: 0.4rem 0.7rem; font-size: 0.8rem; cursor: pointer;">
                    Sign Out
                </button>
            </form>
        </div>
    </header>

    <div class="shell">
        <aside class="sidebar">
            <a href="{{ route('portal.dashboard') }}" class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">🏠 Dashboard</a>
            @if($isParent)
                <a href="{{ route('portal.children') }}" class="nav-link {{ request()->routeIs('portal.children') ? 'active' : '' }}">👨‍👧‍👦 My Children</a>
            @else
                <a href="{{ route('portal.timetable') }}" class="nav-link {{ request()->routeIs('portal.timetable') ? 'active' : '' }}">🗓️ Timetable</a>
            @endif
            <a href="{{ route('portal.attendance') }}" class="nav-link {{ request()->routeIs('portal.attendance') ? 'active' : '' }}">✅ Attendance</a>
            <a href="{{ route('portal.fees') }}" class="nav-link {{ request()->routeIs('portal.fees') ? 'active' : '' }}">💳 Fees</a>
            <a href="{{ route('portal.results') }}" class="nav-link {{ request()->routeIs('portal.results') ? 'active' : '' }}">📊 Results</a>
            <a href="{{ route('portal.lessons') }}" class="nav-link {{ request()->routeIs('portal.lessons') ? 'active' : '' }}">📚 Lessons</a>
            <a href="{{ route('portal.library') }}" class="nav-link {{ request()->routeIs('portal.library') ? 'active' : '' }}">📖 Library</a>
            <a href="{{ route('portal.assignments') }}" class="nav-link {{ request()->routeIs('portal.assignments') ? 'active' : '' }}">📝 Assignments</a>
            <a href="{{ route('portal.quizzes') }}" class="nav-link {{ request()->routeIs('portal.quizzes*') ? 'active' : '' }}">🧪 CBT &amp; Quizzes</a>
            <a href="{{ route('portal.announcements') }}" class="nav-link {{ request()->routeIs('portal.announcements') ? 'active' : '' }}">📣 Announcements</a>
            <a href="{{ route('portal.messages') }}" class="nav-link {{ request()->routeIs('portal.messages') ? 'active' : '' }}">💬 Messages</a>
            <a href="{{ route('portal.profile') }}" class="nav-link {{ request()->routeIs('portal.profile') ? 'active' : '' }}">👤 Profile</a>
        </aside>

        <main>
            @if(session('portal_success'))
                <div class="alert-success">{{ session('portal_success') }}</div>
            @endif
            @if(session('portal_error'))
                <div class="alert-danger">{{ session('portal_error') }}</div>
            @endif

            <div wire:loading style="margin-bottom: 0.75rem; font-size: 0.85rem; color: var(--indigo); font-weight: 600;">
                Loading...
            </div>

            {{ $slot }}
        </main>
    </div>

    <nav class="bottom-nav">
        <a href="{{ route('portal.dashboard') }}" class="{{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">🏠<span>Home</span></a>
        <a href="{{ route('portal.fees') }}" class="{{ request()->routeIs('portal.fees') ? 'active' : '' }}">💳<span>Fees</span></a>
        <a href="{{ route('portal.results') }}" class="{{ request()->routeIs('portal.results') ? 'active' : '' }}">📊<span>Results</span></a>
        <a href="{{ route('portal.messages') }}" class="{{ request()->routeIs('portal.messages') ? 'active' : '' }}">💬<span>Messages</span></a>
        <a href="{{ route('portal.profile') }}" class="{{ request()->routeIs('portal.profile') ? 'active' : '' }}">👤<span>Profile</span></a>
    </nav>

    @livewireScripts
</body>
</html>
