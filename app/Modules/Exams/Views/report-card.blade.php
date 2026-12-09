<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Card - {{ $student->admission_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; padding: 20px; font-size: 11px; }
        .header { background: #1A1B4B; color: #ffffff; padding: 14px 18px; border-bottom: 4px solid #E9B44C; }
        .school-name { font-size: 17px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .sub { font-size: 11px; color: #E9B44C; margin-top: 3px; }
        .meta-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .meta-table td { padding: 5px 8px; border: 1px solid #e2e8f0; }
        .scores-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .scores-table th { background: #1A1B4B; color: #ffffff; padding: 7px 6px; text-align: left; font-size: 10px; }
        .scores-table td { padding: 6px; border: 1px solid #cbd5e1; }
        .summary { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 14px; margin-top: 12px; }
        .psycho-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .psycho-table th, .psycho-table td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
        .psycho-table th { background: #f1f5f9; color: #1A1B4B; }
        .sig { margin-top: 28px; width: 220px; border-top: 1px solid #475569; padding-top: 4px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="Logo" style="height: 36px; float: right;">
        @endif
        <p class="school-name">{{ $school->name }}</p>
        <div class="sub">TERMINAL REPORT CARD &mdash; {{ $term->name }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Student Name:</strong> {{ $student->full_name }}</td>
            <td><strong>Admission No:</strong> {{ $student->admission_no }}</td>
            @if($photoDataUri)
                <td rowspan="2" style="width: 72px; text-align: center;">
                    <img src="{{ $photoDataUri }}" alt="Photo" style="width: 60px; height: 70px; object-fit: cover;">
                </td>
            @endif
        </tr>
        <tr>
            <td><strong>Class:</strong> {{ $schoolClass->display_name }}</td>
            <td><strong>Term:</strong> {{ $term->name }}</td>
        </tr>
    </table>

    <table class="scores-table">
        <thead>
            <tr>
                <th>Subject</th>
                <th>CA1</th>
                <th>CA2</th>
                <th>Exam</th>
                <th>Total</th>
                <th>Grade</th>
                <th>Position</th>
            </tr>
        </thead>
        <tbody>
            @foreach($results as $res)
                <tr>
                    <td>{{ $res->subject?->name }}</td>
                    <td>{{ $res->ca1 ?? '—' }}</td>
                    <td>{{ $res->ca2 ?? '—' }}</td>
                    <td>{{ $res->exam ?? '—' }}</td>
                    <td><strong>{{ $res->total }}</strong></td>
                    <td><strong>{{ $res->grade }}</strong></td>
                    <td>{{ $res->position ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <strong>Term Average:</strong> {{ $reportCard->average }}% &nbsp;|&nbsp;
        <strong>Position in Class:</strong> {{ $reportCard->position ?? '—' }} / {{ $reportCard->total_students }} &nbsp;|&nbsp;
        <strong>Attendance:</strong> {{ $reportCard->attendance_percentage }}%
        <p style="margin: 8px 0 4px;"><strong>Teacher's Remark:</strong> {{ $reportCard->teacher_remark ?? 'Good performance' }}</p>
        <p style="margin: 4px 0 0;"><strong>Principal's Remark:</strong> {{ $reportCard->principal_remark ?? 'Keep up the good work.' }}</p>
    </div>

    @if(!empty($reportCard->psychomotor))
        <table class="psycho-table">
            <thead>
                <tr>
                    <th colspan="2">Psychomotor &amp; Affective Domain (1 - 5)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportCard->psychomotor as $trait => $rating)
                    <tr>
                        <td>{{ $trait }}</td>
                        <td>{{ $rating }} / 5</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="sig">
        Principal's Signature &amp; Stamp
    </div>
</body>
</html>
