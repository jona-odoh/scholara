<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student ID Card - {{ $student->admission_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 16px; color: #1e293b; }
        .card { width: 340px; border: 2px solid #1A1B4B; border-radius: 10px; overflow: hidden; margin-bottom: 24px; }
        .header { background: #1A1B4B; color: #ffffff; padding: 12px 14px; border-bottom: 4px solid #E9B44C; }
        .school-name { font-size: 14px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .card-label { font-size: 10px; color: #E9B44C; letter-spacing: 1px; margin-top: 2px; }
        .body { padding: 14px; background: #ffffff; }
        .row { width: 100%; border-collapse: collapse; }
        .photo-box { width: 82px; height: 96px; border: 2px solid #E9B44C; border-radius: 6px; text-align: center; vertical-align: middle; background: #f1f5f9; font-size: 10px; color: #64748b; }
        .photo-box img { width: 78px; height: 92px; object-fit: cover; }
        .details { padding-left: 12px; vertical-align: top; }
        .student-name { font-size: 14px; font-weight: bold; color: #1A1B4B; margin: 0 0 6px 0; }
        .meta { font-size: 10px; margin: 3px 0; }
        .meta strong { color: #1A1B4B; }
        .qr-cell { text-align: right; vertical-align: bottom; padding-top: 8px; }
        .back-title { font-size: 12px; font-weight: bold; color: #1A1B4B; margin: 0 0 8px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .notice { margin-top: 12px; padding: 8px; background: #f8fafc; border-left: 3px solid #E9B44C; font-size: 10px; font-weight: bold; color: #1A1B4B; }
    </style>
</head>
<body>
    {{-- FRONT SIDE --}}
    <div class="card">
        <div class="header">
            @if($logoDataUri)
                <img src="{{ $logoDataUri }}" alt="Logo" style="height: 28px; float: right;">
            @endif
            <p class="school-name">{{ $school->name }}</p>
            <div class="card-label">STUDENT IDENTITY CARD</div>
        </div>
        <div class="body">
            <table class="row">
                <tr>
                    <td class="photo-box">
                        @if($photoDataUri)
                            <img src="{{ $photoDataUri }}" alt="Student Photo">
                        @else
                            PHOTO
                        @endif
                    </td>
                    <td class="details">
                        <p class="student-name">{{ $student->full_name }}</p>
                        <p class="meta"><strong>Admission No:</strong> {{ $student->admission_no }}</p>
                        <p class="meta"><strong>Class:</strong> {{ $student->class_id ?? 'Unassigned' }}{{ $student->arm ? ' - '.$student->arm : '' }}</p>
                        <p class="meta"><strong>Blood Group:</strong> {{ $student->blood_group ?? 'N/A' }}</p>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="qr-cell">
                        <img src="{{ $qrDataUri }}" alt="QR Code" style="width: 64px; height: 64px;">
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- BACK SIDE --}}
    <div class="card">
        <div class="header">
            <p class="school-name">{{ $school->name }}</p>
            <div class="card-label">EMERGENCY &amp; RETURN INFORMATION</div>
        </div>
        <div class="body">
            <p class="back-title">Emergency Contact</p>
            <p class="meta"><strong>Contact Name:</strong> {{ $student->emergency_contact_name }}</p>
            <p class="meta"><strong>Contact Phone:</strong> {{ $student->emergency_contact_phone }}</p>

            <p class="back-title" style="margin-top: 10px;">School Address</p>
            <p class="meta">{{ $school->address ?? $school->name }}</p>
            @if($school->phone)
                <p class="meta"><strong>School Phone:</strong> {{ $school->phone }}</p>
            @endif

            <div class="notice">
                If found, please return to {{ $school->name }}.
            </div>
        </div>
    </div>
</body>
</html>
