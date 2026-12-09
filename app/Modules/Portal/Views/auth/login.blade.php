<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scholara Portal — Sign In</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --indigo: #1A1B4B; --gold: #E9B44C; --bg: #F8F7FF; --text: #0f172a; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 1rem; overflow: hidden; box-shadow: 0 20px 45px rgba(26, 27, 75, 0.12); }
        .hero { background: var(--indigo); color: #fff; padding: 2rem; text-align: center; border-bottom: 4px solid var(--gold); }
        .hero h1 { font-family: 'Sora', sans-serif; margin: 0; font-size: 1.6rem; }
        .hero p { margin: 0.4rem 0 0; color: #cbd5e1; font-size: 0.9rem; }
        .body { padding: 1.75rem 2rem 2rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--indigo); margin-top: 1rem; margin-bottom: 0.35rem; }
        input[type="email"], input[type="password"] { width: 100%; padding: 0.7rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 0.6rem; font-size: 0.95rem; }
        input:focus { outline: 2px solid var(--gold); border-color: var(--indigo); }
        .btn { width: 100%; margin-top: 1.5rem; padding: 0.85rem; border: 0; border-radius: 0.65rem; background: var(--indigo); color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
        .btn:hover { background: #26286b; }
        .error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 0.75rem; border-radius: 0.5rem; font-size: 0.85rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="card">
        <div class="hero">
            <h1>Scholara <span style="color: var(--gold);">Portal</span></h1>
            <p>Parent &amp; Student Sign In</p>
        </div>
        <div class="body">
            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('portal.login.attempt') }}">
                @csrf
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="parent1@scholara.test" required autofocus>

                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>

                <button type="submit" class="btn">Sign In to Portal</button>
            </form>
        </div>
    </div>
</body>
</html>
