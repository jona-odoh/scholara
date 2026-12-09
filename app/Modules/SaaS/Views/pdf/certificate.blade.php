<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; text-align: center; }
        .frame { border: 6px double #1A1B4B; padding: 36px; margin: 16px; }
        .school { font-size: 24px; font-weight: bold; color: #1A1B4B; }
        .type { font-size: 18px; font-weight: bold; color: #b45309; margin: 12px 0 24px; text-transform: uppercase; }
        .content { font-size: 14px; line-height: 1.7; max-width: 620px; margin: 0 auto 28px; }
        .meta { font-size: 11px; color: #475569; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="school">{{ $school?->name ?? 'Scholara School' }}</div>
        <div class="type">{{ ucfirst($type) }} Certificate</div>
        <div class="content">{{ $content }}</div>
        <div class="meta">Certificate No: <strong>{{ $certNo }}</strong> &bull; Issued: {{ $issuedAt }}</div>
    </div>
</body>
</html>
