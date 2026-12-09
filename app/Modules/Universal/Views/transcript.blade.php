<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Academic Transcript</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 3px solid #1A1B4B; padding-bottom: 10px; margin-bottom: 16px; }
        .school { font-size: 18px; font-weight: bold; color: #1A1B4B; }
        .title { font-size: 14px; color: #b45309; font-weight: bold; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #1A1B4B; color: #ffffff; }
        .summary { background: #f8fafc; padding: 10px; border-left: 4px solid #E9B44C; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school">{{ $school?->name ?? 'Scholara University' }}</div>
        <div class="title">OFFICIAL ACADEMIC TRANSCRIPT</div>
        <div>Student: <strong>{{ $student->full_name }}</strong> &bull; Matric / Admission No: <strong>{{ $student->admission_no }}</strong></div>
    </div>

    @forelse($semesterSummaries as $label => $block)
        <h4 style="margin-bottom: 4px; color: #1A1B4B;">{{ $label }} (Semester GPA: {{ number_format($block['gpa'], 2) }} | Units: {{ $block['units'] }})</h4>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Title</th>
                    <th>Units</th>
                    <th>Score</th>
                    <th>Grade</th>
                    <th>GP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($block['courses'] as $enr)
                    <tr>
                        <td>{{ $enr->course?->code }}</td>
                        <td>{{ $enr->course?->title }}</td>
                        <td>{{ $enr->course?->credit_units }}</td>
                        <td>{{ $enr->total_score ?? '—' }}</td>
                        <td>{{ $enr->grade ?? '—' }}</td>
                        <td>{{ $enr->grade_point !== null ? number_format($enr->grade_point, 2) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p>No completed course records yet.</p>
    @endforelse

    <div class="summary">
        Cumulative Grade Point Average (CGPA): {{ number_format($cgpa, 2) }} / 5.00
    </div>
</body>
</html>
