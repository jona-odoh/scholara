@php
    $primary = $school->branding['primary_color'] ?? '#1A1B4B';
    $secondary = $school->branding['secondary_color'] ?? '#E9B44C';
@endphp
<!DOCTYPE html>
<html lang="{{ $school->locale ?? 'en' }}" dir="{{ ($school->locale ?? 'en') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school->name }} — Portal Login</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: {{ $primary }}; font-family: Inter, system-ui, sans-serif; padding: 1rem; }
        .box { width: 100%; max-width: 400px; background: #fff; border-radius: 1rem; padding: 2rem; border-top: 5px solid {{ $secondary }}; }
        input { width: 100%; box-sizing: border-box; padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; margin-bottom: 0.85rem; }
        button { width: 100%; background: {{ $primary }}; color: #fff; border: 0; padding: 0.75rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <h2 style="margin-top: 0; color: {{ $primary }};">{{ $school->name }}</h2>
        <p style="color: #64748b; font-size: 0.875rem; margin-top: -0.4rem;">Parent &amp; Student Portal Sign In</p>
        <form method="POST" action="{{ route('portal.login.attempt') }}">
            @csrf
            <input type="email" name="email" required placeholder="Email address">
            <input type="password" name="password" required placeholder="Password">
            <button type="submit">Sign In</button>
        </form>
    </div>
</body>
</html>
