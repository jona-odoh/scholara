<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Careers at {{ $school->name }} — Scholara</title>
    <style>
        :root { --indigo: #1A1B4B; --gold: #E9B44C; --bg: #F8F7FF; --text: #0f172a; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
        header { background: var(--indigo); color: #fff; padding: 2rem 1rem; border-bottom: 4px solid var(--gold); text-align: center; }
        header h1 { margin: 0; font-size: 1.75rem; }
        .container { max-width: 820px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #fff; border-radius: 0.85rem; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 8px 20px rgba(26,27,75,0.06); }
        .badge { display: inline-block; background: var(--indigo); color: var(--gold); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--indigo); margin-top: 0.75rem; margin-bottom: 0.25rem; }
        input, textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; }
        button { margin-top: 1rem; background: var(--indigo); color: #fff; border: 0; padding: 0.7rem 1.4rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; }
        .alert { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.9rem 1rem; border-radius: 0.6rem; margin-bottom: 1.25rem; }
    </style>
</head>
<body>
    <header>
        <h1>Careers at <span style="color: var(--gold);">{{ $school->name }}</span></h1>
        <p style="margin: 0.4rem 0 0; color: #cbd5e1;">Join our mission to deliver excellence in education</p>
    </header>

    <div class="container">
        @if(session('career_success'))
            <div class="alert">{{ session('career_success') }}</div>
        @endif

        @forelse($postings as $posting)
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 0.5rem;">
                    <h2 style="margin: 0; color: var(--indigo);">{{ $posting->title }}</h2>
                    <span class="badge">{{ $posting->department }}</span>
                </div>
                <p style="font-size: 0.85rem; color: #64748b;">
                    Deadline: {{ $posting->deadline?->format('M d, Y') }}
                    @if($posting->salary_range)
                        &bull; Salary: {{ $posting->salary_range }}
                    @endif
                </p>
                <p>{{ $posting->description }}</p>
                <p><strong>Requirements:</strong> {{ $posting->requirements }}</p>

                <details style="margin-top: 1rem;">
                    <summary style="cursor: pointer; font-weight: 700; color: var(--indigo);">Apply for this position &rarr;</summary>
                    <form method="POST" action="{{ route('hr.careers.apply', [$school->slug, $posting->id]) }}" enctype="multipart/form-data">
                        @csrf
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>

                        <label>Email *</label>
                        <input type="email" name="email" required>

                        <label>Phone *</label>
                        <input type="tel" name="phone" required>

                        <label>CV (PDF/DOC/DOCX, max 4MB) *</label>
                        <input type="file" name="cv" accept=".pdf,.doc,.docx" required>

                        <label>Cover Letter</label>
                        <textarea name="cover_letter" rows="3"></textarea>

                        <button type="submit">Submit Application</button>
                    </form>
                </details>
            </div>
        @empty
            <div class="card" style="text-align: center; color: #64748b;">
                No open positions at this time. Please check back later!
            </div>
        @endforelse
    </div>
</body>
</html>
