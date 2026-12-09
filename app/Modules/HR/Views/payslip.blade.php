<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip - {{ $staffNo }} - {{ $payroll->month }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; padding: 22px; font-size: 11px; }
        .header { background: #1A1B4B; color: #fff; padding: 14px 18px; border-bottom: 4px solid #E9B44C; }
        .school-name { font-size: 16px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .sub { font-size: 10px; color: #E9B44C; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background: #f8fafc; color: #1A1B4B; }
        .right { text-align: right; }
        .net-box { margin-top: 14px; padding: 12px 16px; background: #ecfdf5; border: 1px solid #10b981; border-radius: 6px; font-size: 15px; font-weight: bold; color: #065f46; }
        .sig { margin-top: 32px; width: 220px; border-top: 1px solid #475569; padding-top: 5px; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="Logo" style="height: 34px; float: right;">
        @endif
        <p class="school-name">{{ $school->name }}</p>
        <div class="sub">STAFF PAYSLIP &mdash; {{ $payroll->month }}</div>
    </div>

    <table>
        <tr>
            <th>Staff Name</th>
            <td>{{ $staff->name }}</td>
            <th>Staff No</th>
            <td>{{ $staffNo }}</td>
        </tr>
        <tr>
            <th>Position</th>
            <td>{{ $profile?->position ?? 'Staff' }}</td>
            <th>Pay Month</th>
            <td>{{ $payroll->month }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Earnings / Deductions</th>
                <th class="right">Amount (NGN)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Basic Salary</strong></td>
                <td class="right">{{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $payroll->basic_salary_kobo) }}</td>
            </tr>
            @foreach(($payroll->allowances_breakdown ?? []) as $label => $kobo)
                <tr>
                    <td>Allowance: {{ $label }}</td>
                    <td class="right">+ {{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $kobo) }}</td>
                </tr>
            @endforeach
            <tr>
                <td><strong>Gross Pay</strong></td>
                <td class="right"><strong>{{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $payroll->gross_kobo) }}</strong></td>
            </tr>
            @foreach(($payroll->deductions_breakdown ?? []) as $label => $kobo)
                <tr>
                    <td>Deduction: {{ $label }}</td>
                    <td class="right">- {{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $kobo) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="net-box">
        Net Pay: {{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $payroll->net_kobo) }}
    </div>

    <div class="sig">
        Authorized Signature (Bursar / Admin)
    </div>
</body>
</html>
