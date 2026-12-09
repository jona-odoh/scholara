<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — {{ config('app.name', 'Scholara') }}</title>
</head>
<body>
    <main>
        <h1>Welcome to Scholara, {{ auth()->user()?->name }}</h1>
        <p>Active School ID: {{ auth()->user()?->school_id ?? 'Platform Super Admin' }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign Out</button>
        </form>
    </main>
</body>
</html>
