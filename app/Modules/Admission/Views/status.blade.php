<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Status — Scholara</title>
    <style>
        :root { --indigo: #1A1B4B; --gold: #E9B44C; --bg: #f8fafc; --text: #0f172a; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
        header { background: var(--indigo); color: #fff; padding: 1.75rem 1rem; border-bottom: 4px solid var(--gold); text-align: center; }
        .container { max-width: 600px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #fff; border-radius: 0.75rem; padding: 2rem; box-shadow: 0 10px 25px rgba(26, 27, 75, 0.08); }
        .badge { display: inline-block; padding: 0.35rem 0.75rem; border-radius: 999px; font-weight: 700; font-size: 0.85rem; text-transform: uppercase; background: var(--indigo); color: var(--gold); }
        .alert { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.25rem; }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-top: 1rem; margin-bottom: 0.25rem; color: var(--indigo); }
        input { width: 100%; box-sizing: border-box; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; }
        button { margin-top: 1.25rem; background: var(--indigo); color: #fff; border: 0; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <header>
        <h1 style="margin: 0;">Scholara Application Status</h1>
    </header>

    <div class="container">
        <div class="card">
            @if(session('status_message'))
                <div class="alert">{{ session('status_message') }}</div>
            @endif

            @if($verified)
                <h2 style="margin-top: 0; color: var(--indigo);">{{ $application->full_name }}</h2>
                <p><strong>Reference Code:</strong> {{ $application->reference_code }}</p>
                <p><strong>School:</strong> {{ $application->school?->name }}</p>
                <p><strong>Class Applying For:</strong> {{ $application->class_applying_for }}</p>
                <p><strong>Applied At:</strong> {{ $application->applied_at?->format('M d, Y H:i') }}</p>
                <p><strong>Current Status:</strong> <span class="badge">{{ str_replace('_', ' ', $application->status) }}</span></p>
            @else
                <h2 style="margin-top: 0; color: var(--indigo);">Verify Your Application</h2>
                <p>Enter the guardian phone number and reference code to view this application's status.</p>
                <form method="GET" action="{{ route('admission.status', $application->id) }}">
                    <label for="phone">Guardian Phone</label>
                    <input id="phone" type="text" name="phone" value="{{ $phone }}" required>

                    <label for="ref">Reference Code</label>
                    <input id="ref" type="text" name="ref" value="{{ $ref }}" required>

                    <button type="submit">Check Status</button>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
