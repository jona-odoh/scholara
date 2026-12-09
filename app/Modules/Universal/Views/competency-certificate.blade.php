<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Competency Certificate</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .frame { border: 4px double #1A1B4B; padding: 24px; }
        .school { font-size: 20px; font-weight: bold; color: #1A1B4B; text-align: center; }
        .title { font-size: 15px; font-weight: bold; color: #b45309; text-align: center; margin: 8px 0 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        th { background: #1A1B4B; color: #ffffff; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="school">{{ $school?->name ?? 'Vocational Academy' }}</div>
        <div class="title">CERTIFICATE OF VOCATIONAL COMPETENCY</div>
        <p>Trainee: <strong>{{ $student->full_name }}</strong> ({{ $student->admission_no }}) &bull; Overall Competency Rate: <strong>{{ $competencyRate }}%</strong></p>

        <table>
            <thead>
                <tr>
                    <th>Skill Module</th>
                    <th>Trade</th>
                    <th>Theory (40)</th>
                    <th>Practical (60)</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($assessments as $item)
                    <tr>
                        <td>{{ $item->skillModule?->title }}</td>
                        <td>{{ $item->skillModule?->trade }}</td>
                        <td>{{ $item->theory_score }}</td>
                        <td>{{ $item->practical_score }}</td>
                        <td>{{ $item->total }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $item->competency)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>
