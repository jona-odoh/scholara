<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Result Checker — Scholara</title>
    <style>
        :root { --indigo: #1A1B4B; --gold: #E9B44C; --bg: #f8fafc; --text: #0f172a; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
        header { background: var(--indigo); color: #fff; padding: 2rem 1rem; border-bottom: 4px solid var(--gold); text-align: center; }
        header h1 { margin: 0; font-size: 1.75rem; }
        .container { max-width: 760px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #fff; border-radius: 0.75rem; padding: 2rem; box-shadow: 0 10px 25px rgba(26, 27, 75, 0.08); }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-top: 1rem; margin-bottom: 0.35rem; color: var(--indigo); }
        input { width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; }
        button { margin-top: 1.25rem; background: var(--indigo); color: #fff; border: 0; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        th, td { border: 1px solid #e2e8f0; padding: 0.65rem; text-align: left; }
        th { background: var(--indigo); color: #fff; }
    </style>
</head>
<body>
    <header>
        <h1>Scholara <span style="color: var(--gold);">Result Checker</span></h1>
        <p style="margin: 0.5rem 0 0; color: #cbd5e1;">Enter your Admission Number and Result Checker PIN</p>
    </header>

    <div class="container">
        <div class="card">
            @if ($errors->any())
                <div class="alert-error">
                    <ul style="margin: 0; padding-left: 1.25rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('results.check.submit') }}">
                @csrf
                <label for="admission_no">Admission Number</label>
                <input id="admission_no" type="text" name="admission_no" value="{{ old('admission_no') }}" placeholder="SCH-2026-00001" required>

                <label for="pin_code">Result Checker PIN</label>
                <input id="pin_code" type="text" name="pin_code" value="{{ old('pin_code') }}" placeholder="PIN-XXXX-XXXX" required>

                <button type="submit">Check Result</button>
            </form>

            @if($resultData)
                <hr style="margin: 2rem 0; border: 0; border-top: 1px solid #e2e8f0;">
                <h2 style="color: var(--indigo); margin-top: 0;">{{ $resultData['student']->full_name }}</h2>
                <p>
                    <strong>Admission No:</strong> {{ $resultData['student']->admission_no }} |
                    <strong>Class:</strong> {{ $resultData['student']->schoolClass?->display_name }} |
                    <strong>Term:</strong> {{ $resultData['term']?->name }}
                </p>

                <table>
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
                        @foreach($resultData['results'] as $row)
                            <tr>
                                <td>{{ $row->subject?->name }}</td>
                                <td>{{ $row->ca1 ?? '—' }}</td>
                                <td>{{ $row->ca2 ?? '—' }}</td>
                                <td>{{ $row->exam ?? '—' }}</td>
                                <td><strong>{{ $row->total }}</strong></td>
                                <td><strong>{{ $row->grade }}</strong></td>
                                <td>{{ $row->position ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($resultData['report_card'])
                    <p style="margin-top: 1rem;">
                        <strong>Term Average:</strong> {{ $resultData['report_card']->average }}% |
                        <strong>Class Position:</strong> {{ $resultData['report_card']->position }} / {{ $resultData['report_card']->total_students }} |
                        <strong>Attendance:</strong> {{ $resultData['report_card']->attendance_percentage }}%
                    </p>
                @endif
            @endif
        </div>
    </div>
</body>
</html>
