<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 6px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; margin: 0; color: #0f172a; }
        .card { border: 2px solid #1A1B4B; border-radius: 6px; padding: 6px; height: 132px; }
        .top { background: #1A1B4B; color: #fff; padding: 4px 6px; font-weight: bold; font-size: 9px; border-bottom: 2px solid #E9B44C; }
        .body { margin-top: 6px; }
        .name { font-size: 10px; font-weight: bold; color: #1A1B4B; }
        .meta { font-size: 7.5px; color: #334155; margin-top: 2px; }
        .qr { font-size: 6px; color: #475569; margin-top: 5px; word-break: break-all; background: #f1f5f9; padding: 3px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">{{ $school?->name ?? 'SCHOLARA' }} &mdash; IDENTITY CARD</div>
        <div class="body">
            <div class="name">{{ $fullName }}</div>
            <div class="meta">{{ $codeLabel }}: <strong>{{ $codeValue }}</strong> &bull; {{ $subtitle }}</div>
            <div class="meta">Blood Group: {{ $bloodGroup }} &bull; Emergency: {{ $emergency }}</div>
            <div class="meta">Card No: {{ $cardNo }}</div>
            <div class="qr">QR: {{ $qrData }}</div>
        </div>
    </div>
</body>
</html>
