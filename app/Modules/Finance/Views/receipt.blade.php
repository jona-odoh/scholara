<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - {{ $receiptNo }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; padding: 24px; font-size: 12px; }
        .header { background: #1A1B4B; color: #ffffff; padding: 16px 20px; border-bottom: 4px solid #E9B44C; }
        .school-name { font-size: 18px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .subtitle { font-size: 11px; color: #E9B44C; margin-top: 4px; }
        .box { border: 1px solid #cbd5e1; border-top: 0; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; color: #1A1B4B; width: 35%; }
        .amount-banner { margin-top: 16px; padding: 12px 16px; background: #ecfdf5; border: 1px solid #10b981; border-radius: 6px; font-size: 16px; font-weight: bold; color: #065f46; }
        .signature { margin-top: 36px; width: 220px; border-top: 1px solid #475569; padding-top: 6px; font-size: 11px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="School Logo" style="height: 36px; float: right;">
        @endif
        <p class="school-name">{{ $school->name }}</p>
        <div class="subtitle">OFFICIAL PAYMENT RECEIPT &mdash; {{ $receiptNo }}</div>
    </div>

    <div class="box">
        <table>
            <tr>
                <th>Receipt Number</th>
                <td><strong>{{ $receiptNo }}</strong></td>
            </tr>
            <tr>
                <th>Invoice Number</th>
                <td>{{ $invoice->invoice_no }}</td>
            </tr>
            <tr>
                <th>Student Name</th>
                <td>{{ $student->full_name }}</td>
            </tr>
            <tr>
                <th>Admission Number</th>
                <td>{{ $student->admission_no }}</td>
            </tr>
            <tr>
                <th>Class</th>
                <td>{{ $student->schoolClass?->display_name ?? $student->class_name_backup ?? '—' }}</td>
            </tr>
            <tr>
                <th>Payment Method</th>
                <td>{{ str($payment->method)->replace('_', ' ')->upper() }}</td>
            </tr>
            <tr>
                <th>Reference</th>
                <td>{{ $payment->reference }}</td>
            </tr>
            <tr>
                <th>Payment Date</th>
                <td>{{ ($payment->paid_at ?? $payment->created_at)?->format('F d, Y H:i') }}</td>
            </tr>
        </table>

        <div class="amount-banner">
            Amount Paid: {{ $formattedAmount }}
        </div>

        <div class="signature">
            Verified By: {{ $payment->verifier?->name ?? 'School Bursar / Admin' }}<br>
            Authorized Signature
        </div>
    </div>
</body>
</html>
