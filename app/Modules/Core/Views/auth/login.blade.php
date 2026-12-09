<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — {{ config('app.name', 'Scholara') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem; border-radius: 0.75rem; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); width: 100%; max-width: 400px; }
        h1 { margin-top: 0; font-size: 1.5rem; }
        label { display: block; font-weight: 600; margin-top: 1rem; margin-bottom: 0.25rem; font-size: 0.875rem; }
        input[type="email"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 0.625rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; }
        button { width: 100%; margin-top: 1.5rem; padding: 0.75rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; font-weight: 600; cursor: pointer; }
        .error { color: #dc2626; font-size: 0.875rem; margin-top: 0.5rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Scholara Sign In</h1>
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>

            <button type="submit">Sign In</button>
        </form>
    </div>
</body>
</html>
