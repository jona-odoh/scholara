@php
    $primary = $school->branding['primary_color'] ?? '#1A1B4B';
    $secondary = $school->branding['secondary_color'] ?? '#E9B44C';
    $isRtl = ($school->locale ?? 'en') === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $school->locale ?? 'en' }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school->name }} — Powered by Scholara</title>
    <style>
        body { margin: 0; font-family: Inter, system-ui, sans-serif; background: #F8F7FF; color: #0f172a; }
        .hero { background: {{ $primary }}; color: #fff; padding: 3.5rem 1.5rem; text-align: center; border-bottom: 5px solid {{ $secondary }}; }
        .btn { display: inline-block; padding: 0.75rem 1.4rem; border-radius: 0.6rem; font-weight: 700; text-decoration: none; margin: 0.4rem; }
        .btn-gold { background: {{ $secondary }}; color: {{ $primary }}; }
        .btn-outline { border: 2px solid #fff; color: #fff; }
        .wrap { max-width: 960px; margin: 2rem auto; padding: 0 1rem; display: grid; gap: 1.5rem; }
        .card { background: #fff; border-radius: 0.9rem; padding: 1.5rem; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <section class="hero">
        <h1 style="margin: 0; font-size: 2.25rem;">{{ $school->name }}</h1>
        <p style="opacity: 0.9; margin: 0.6rem 0 1.4rem;">{{ $school->address ?? 'Excellence in Education' }}</p>
        <a href="{{ route('school.branded-login', $school->slug) }}" class="btn btn-gold">Portal Login</a>
        <a href="/admissions/apply" class="btn btn-outline">Apply for Admission</a>
    </section>

    <div class="wrap">
        <div class="card">
            <h2 style="margin-top: 0; color: {{ $primary }};">About {{ $school->name }}</h2>
            <p>Welcome to the official digital campus of {{ $school->name }}. Parents, students, and staff can access attendance, fees, results, lessons, and announcements online.</p>
            <p style="font-size: 0.9rem; color: #475569;">Email: {{ $school->email ?? 'N/A' }} &bull; Phone: {{ $school->phone ?? 'N/A' }}</p>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; color: {{ $primary }};">Contact Front Office</h2>
            @if(session('contact_success'))
                <div style="background: #dcfce7; color: #166534; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem;">{{ session('contact_success') }}</div>
            @endif
            <form method="POST" action="{{ route('school.contact', $school->slug) }}" style="display: grid; gap: 0.75rem;">
                @csrf
                <input type="text" name="name" required placeholder="Your Name" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <input type="text" name="subject" required placeholder="Subject" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;">
                <textarea name="message" required rows="3" placeholder="How can we help?" style="padding: 0.65rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"></textarea>
                <button type="submit" style="background: {{ $primary }}; color: #fff; border: 0; padding: 0.75rem 1.25rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; width: fit-content;">Send Enquiry</button>
            </form>
        </div>
    </div>
</body>
</html>
