<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; }
        h2 { margin: 0 0 8px; color: #1A1B4B; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #1A1B4B; color: #fff; }
    </style>
</head>
<body>
    <h2>{{ $school?->name ?? 'Scholara' }} — Master Broadsheet ({{ $schoolClass->display_name }} &bull; {{ $term->name }})</h2>
    <table>
        <thead>
            <tr>
                <th>Pos</th>
                <th>Admission No</th>
                <th>Student</th>
                @foreach($subjects as $sub)
                    <th>{{ $sub['name'] }}</th>
                @endforeach
                <th>Total</th>
                <th>Average</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td>{{ $row['position'] }}</td>
                    <td>{{ $row['admission_no'] }}</td>
                    <td>{{ $row['student_name'] }}</td>
                    @foreach($subjects as $sub)
                        <td>{{ $row['scores'][$sub['id']] ?? '—' }}</td>
                    @endforeach
                    <td><strong>{{ $row['total'] }}</strong></td>
                    <td><strong>{{ $row['average'] }}%</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
