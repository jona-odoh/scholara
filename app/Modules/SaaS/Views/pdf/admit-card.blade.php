<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        .box { border: 2px solid #1A1B4B; padding: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #1A1B4B; border-bottom: 2px solid #E9B44C; padding-bottom: 6px; }
    </style>
</head>
<body>
    <div class="box">
        <div class="title">{{ $school?->name ?? 'Scholara' }} — EXAM ADMIT CARD</div>
        <p><strong>Examination:</strong> {{ $examTitle }}</p>
        <p><strong>Student:</strong> {{ $student->full_name }} ({{ $student->admission_no }})</p>
        <p><strong>Class:</strong> {{ $student->schoolClass?->display_name ?? '—' }}</p>
        <p><strong>Hall:</strong> {{ $hall }} &bull; <strong>Seat No:</strong> {{ $seatNo }}</p>
    </div>
</body>
</html>
