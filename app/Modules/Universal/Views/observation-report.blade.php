<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Montessori Observation Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 3px solid #1A1B4B; padding-bottom: 10px; margin-bottom: 16px; }
        .school { font-size: 18px; font-weight: bold; color: #1A1B4B; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #1A1B4B; color: #ffffff; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school">{{ $school?->name ?? 'Montessori School' }}</div>
        <div style="font-weight: bold; color: #b45309;">MONTESSORI OBSERVATION PROGRESS REPORT</div>
        <div>Child: <strong>{{ $student->full_name }}</strong> &bull; Overall Mastery: <strong>{{ $progress['overall_percentage'] }}%</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Montessori Area</th>
                <th>Mastered</th>
                <th>Total Observed</th>
                <th>Mastery %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($progress['areas'] as $area)
                <tr>
                    <td>{{ $area['label'] }}</td>
                    <td>{{ $area['mastered'] }}</td>
                    <td>{{ $area['total'] }}</td>
                    <td>{{ $area['percentage'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
