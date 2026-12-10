<?php

namespace App\Modules\Parity\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Models\StaffAttendance;
use App\Modules\Exams\Models\Result;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\FeeService;
use App\Modules\HR\Models\Payroll;
use App\Modules\Library\Models\BookLoan;
use App\Modules\SaaS\Models\IncomeRecord;

class ReportsService
{
    /** @var array<string, string> */
    public const CATALOG = [
        'income' => 'Income Report',
        'expenditure' => 'Expenditure Report',
        'invoice' => 'Invoice Report',
        'due_fee' => 'Due Fee Report',
        'fee_collection' => 'Fee Collection Report',
        'accounting_balance' => 'Accounting Balance Report',
        'library' => 'Library Report',
        'student_attendance' => 'Student Attendance Report (Daily)',
        'student_yearly_attendance' => 'Student Yearly Attendance Report',
        'teacher_attendance' => 'Teacher Attendance Report',
        'teacher_yearly' => 'Teacher Yearly Attendance Report',
        'employee_attendance' => 'Employee Attendance Report',
        'employee_yearly' => 'Employee Yearly Attendance Report',
        'student' => 'Student List Report',
        'student_invoice' => 'Student Invoice Report',
        'student_activity' => 'Student Activity Report',
        'payroll' => 'Payroll Report',
        'daily_transaction' => 'Daily Transaction Report',
        'daily_statement' => 'Daily Statement Report',
        'exam_result' => 'Exam Result Pass Rate Report',
    ];

    /**
     * Run any of the 20 legacy-parity reports with safe parameterized filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{title: string, columns: list<string>, rows: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public function generate(string $key, int $schoolId, array $filters = []): array
    {
        $from = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to_date'] ?? now()->toDateString();
        $classId = isset($filters['class_id']) ? (int) $filters['class_id'] : null;
        $sectionId = isset($filters['section_id']) ? (int) $filters['section_id'] : null;
        $termId = isset($filters['term_id']) ? (int) $filters['term_id'] : null;

        return match ($key) {
            'income' => $this->incomeReport($schoolId, $from, $to),
            'expenditure' => $this->expenditureReport($schoolId, $from, $to),
            'invoice', 'student_invoice' => $this->invoiceReport($schoolId, $termId, false),
            'due_fee' => $this->invoiceReport($schoolId, $termId, true),
            'fee_collection', 'daily_transaction' => $this->paymentReport($schoolId, $key === 'daily_transaction' ? now()->toDateString() : $from, $to, self::CATALOG[$key]),
            'accounting_balance', 'daily_statement' => $this->balanceReport($schoolId, $key === 'daily_statement' ? now()->toDateString() : $from, $to, self::CATALOG[$key]),
            'library' => $this->libraryReport($schoolId),
            'student_attendance', 'student_yearly_attendance' => $this->studentAttendanceReport($schoolId, $classId, $sectionId, $key === 'student_yearly_attendance' ? now()->startOfYear()->toDateString() : $from, $to, self::CATALOG[$key]),
            'teacher_attendance', 'teacher_yearly', 'employee_attendance', 'employee_yearly' => $this->staffAttendanceReport($schoolId, str_contains($key, 'yearly') ? now()->startOfYear()->toDateString() : $from, $to, self::CATALOG[$key]),
            'student', 'student_activity' => $this->studentReport($schoolId, $classId, $sectionId, self::CATALOG[$key]),
            'payroll' => $this->payrollReport($schoolId),
            'exam_result' => $this->examResultReport($schoolId, $classId, $termId),
            default => ['title' => 'Unknown Report', 'columns' => [], 'rows' => [], 'summary' => []],
        };
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function toCsv(array $columns, array $rows): string
    {
        $lines = [implode(',', array_map(fn (string $c): string => '"'.str_replace('"', '""', $c).'"', $columns))];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map(fn (mixed $v): string => '"'.str_replace('"', '""', (string) $v).'"', array_values($row)));
        }

        return implode("\n", $lines);
    }

    /** @return array<string, mixed> */
    protected function incomeReport(int $schoolId, string $from, string $to): array
    {
        $payments = Payment::query()->forSchool($schoolId)->where('status', 'verified')->whereBetween('paid_at', [$from.' 00:00:00', $to.' 23:59:59'])->get();
        $otherIncome = IncomeRecord::query()->forSchool($schoolId)->whereBetween('income_date', [$from, $to])->get();

        $rows = [];
        foreach ($payments as $p) {
            $rows[] = ['Date' => $p->paid_at?->toDateString(), 'Source' => 'Fee Payment ('.$p->method.')', 'Amount' => FeeService::formatKobo((int) $p->amount_kobo)];
        }
        foreach ($otherIncome as $inc) {
            $rows[] = ['Date' => $inc->income_date?->toDateString(), 'Source' => $inc->category.': '.$inc->description, 'Amount' => FeeService::formatKobo((int) $inc->amount_kobo)];
        }

        $totalKobo = (int) $payments->sum('amount_kobo') + (int) $otherIncome->sum('amount_kobo');

        return ['title' => 'Income Report', 'columns' => ['Date', 'Source', 'Amount'], 'rows' => $rows, 'summary' => ['total_kobo' => $totalKobo, 'total_formatted' => FeeService::formatKobo($totalKobo)]];
    }

    /** @return array<string, mixed> */
    protected function expenditureReport(int $schoolId, string $from, string $to): array
    {
        $expenses = Expense::query()->forSchool($schoolId)->whereBetween('expense_date', [$from, $to])->get();
        $rows = $expenses->map(fn (Expense $e): array => [
            'Date' => $e->expense_date?->toDateString(),
            'Category' => $e->category,
            'Description' => $e->description,
            'Amount' => FeeService::formatKobo((int) $e->amount_kobo),
        ])->values()->all();

        $totalKobo = (int) $expenses->sum('amount_kobo');

        return ['title' => 'Expenditure Report', 'columns' => ['Date', 'Category', 'Description', 'Amount'], 'rows' => $rows, 'summary' => ['total_kobo' => $totalKobo, 'total_formatted' => FeeService::formatKobo($totalKobo)]];
    }

    /** @return array<string, mixed> */
    protected function invoiceReport(int $schoolId, ?int $termId, bool $dueOnly): array
    {
        $invoices = Invoice::query()
            ->forSchool($schoolId)
            ->with('student')
            ->where('status', '!=', 'cancelled')
            ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
            ->when($dueOnly, fn ($q) => $q->where('balance_kobo', '>', 0))
            ->get();

        $rows = $invoices->map(fn (Invoice $inv): array => [
            'Invoice No' => $inv->invoice_no,
            'Student' => $inv->student?->full_name ?? '—',
            'Total' => FeeService::formatKobo((int) $inv->total_kobo),
            'Paid' => FeeService::formatKobo((int) $inv->paid_kobo),
            'Balance' => FeeService::formatKobo((int) $inv->balance_kobo),
            'Status' => ucfirst($inv->status),
        ])->values()->all();

        return [
            'title' => $dueOnly ? 'Due Fee Report' : 'Invoice Report',
            'columns' => ['Invoice No', 'Student', 'Total', 'Paid', 'Balance', 'Status'],
            'rows' => $rows,
            'summary' => ['count' => count($rows), 'balance_kobo' => (int) $invoices->sum('balance_kobo')],
        ];
    }

    /** @return array<string, mixed> */
    protected function paymentReport(int $schoolId, string $from, string $to, string $title): array
    {
        $payments = Payment::query()->forSchool($schoolId)->with('student')->where('status', 'verified')->whereBetween('paid_at', [$from.' 00:00:00', $to.' 23:59:59'])->get();
        $rows = $payments->map(fn (Payment $p): array => [
            'Reference' => $p->reference,
            'Student' => $p->student?->full_name ?? '—',
            'Method' => strtoupper($p->method),
            'Amount' => FeeService::formatKobo((int) $p->amount_kobo),
            'Date' => $p->paid_at?->toDateTimeString(),
        ])->values()->all();

        return ['title' => $title, 'columns' => ['Reference', 'Student', 'Method', 'Amount', 'Date'], 'rows' => $rows, 'summary' => ['total_kobo' => (int) $payments->sum('amount_kobo')]];
    }

    /** @return array<string, mixed> */
    protected function balanceReport(int $schoolId, string $from, string $to, string $title): array
    {
        $income = $this->incomeReport($schoolId, $from, $to)['summary']['total_kobo'];
        $expense = $this->expenditureReport($schoolId, $from, $to)['summary']['total_kobo'];
        $net = $income - $expense;

        return [
            'title' => $title,
            'columns' => ['Metric', 'Amount'],
            'rows' => [
                ['Metric' => 'Total Income', 'Amount' => FeeService::formatKobo($income)],
                ['Metric' => 'Total Expenditure', 'Amount' => FeeService::formatKobo($expense)],
                ['Metric' => 'Net Balance', 'Amount' => FeeService::formatKobo($net)],
            ],
            'summary' => ['income_kobo' => $income, 'expense_kobo' => $expense, 'net_kobo' => $net],
        ];
    }

    /** @return array<string, mixed> */
    protected function libraryReport(int $schoolId): array
    {
        $loans = BookLoan::query()->forSchool($schoolId)->with(['book', 'student'])->get();
        $rows = $loans->map(fn (BookLoan $l): array => [
            'Book' => $l->book?->title ?? '—',
            'Student' => $l->student?->full_name ?? '—',
            'Status' => ucfirst($l->status),
            'Due Date' => $l->due_date?->toDateString(),
            'Fine' => FeeService::formatKobo((int) $l->fine_kobo),
        ])->values()->all();

        return ['title' => 'Library Report', 'columns' => ['Book', 'Student', 'Status', 'Due Date', 'Fine'], 'rows' => $rows, 'summary' => ['total_loans' => count($rows), 'fines_kobo' => (int) $loans->sum('fine_kobo')]];
    }

    /** @return array<string, mixed> */
    protected function studentAttendanceReport(int $schoolId, ?int $classId, ?int $sectionId, string $from, string $to, string $title): array
    {
        $records = Attendance::query()
            ->forSchool($schoolId)
            ->with('student')
            ->whereBetween('date', [$from, $to])
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->when($sectionId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('section_id', $sectionId)))
            ->limit(200)
            ->get();

        $rows = $records->map(fn (Attendance $a): array => [
            'Date' => $a->date?->toDateString(),
            'Student' => $a->student?->full_name ?? '—',
            'Status' => ucfirst($a->status),
        ])->values()->all();

        return ['title' => $title, 'columns' => ['Date', 'Student', 'Status'], 'rows' => $rows, 'summary' => ['total_records' => count($rows)]];
    }

    /** @return array<string, mixed> */
    protected function staffAttendanceReport(int $schoolId, string $from, string $to, string $title): array
    {
        $records = StaffAttendance::query()->forSchool($schoolId)->with('user')->whereBetween('date', [$from, $to])->limit(200)->get();
        $rows = $records->map(fn (StaffAttendance $a): array => [
            'Date' => $a->date?->toDateString(),
            'Staff' => $a->user?->name ?? '—',
            'Status' => ucfirst($a->status),
        ])->values()->all();

        return ['title' => $title, 'columns' => ['Date', 'Staff', 'Status'], 'rows' => $rows, 'summary' => ['total_records' => count($rows)]];
    }

    /** @return array<string, mixed> */
    protected function studentReport(int $schoolId, ?int $classId, ?int $sectionId, string $title): array
    {
        $students = Student::query()
            ->forSchool($schoolId)
            ->with(['schoolClass', 'section'])
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->when($sectionId !== null, fn ($q) => $q->where('section_id', $sectionId))
            ->get();

        $rows = $students->map(fn (Student $s): array => [
            'Admission No' => $s->admission_no,
            'Name' => $s->full_name,
            'Class' => $s->schoolClass?->display_name ?? '—',
            'Section' => $s->section?->name ?? '—',
            'Status' => ucfirst($s->status),
        ])->values()->all();

        return ['title' => $title, 'columns' => ['Admission No', 'Name', 'Class', 'Section', 'Status'], 'rows' => $rows, 'summary' => ['total_students' => count($rows)]];
    }

    /** @return array<string, mixed> */
    protected function payrollReport(int $schoolId): array
    {
        $payrolls = Payroll::query()->forSchool($schoolId)->with('user')->latest('month')->limit(100)->get();
        $rows = $payrolls->map(fn (Payroll $p): array => [
            'Month' => $p->month,
            'Staff' => $p->user?->name ?? '—',
            'Gross' => FeeService::formatKobo((int) $p->gross_kobo),
            'Net' => FeeService::formatKobo((int) $p->net_kobo),
            'Status' => ucfirst($p->status),
        ])->values()->all();

        return ['title' => 'Payroll Report', 'columns' => ['Month', 'Staff', 'Gross', 'Net', 'Status'], 'rows' => $rows, 'summary' => ['total_net_kobo' => (int) $payrolls->sum('net_kobo')]];
    }

    /** @return array<string, mixed> */
    protected function examResultReport(int $schoolId, ?int $classId, ?int $termId): array
    {
        $results = Result::query()
            ->forSchool($schoolId)
            ->with('schoolClass')
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
            ->get()
            ->groupBy('class_id');

        $rows = [];
        foreach ($results as $cId => $items) {
            $total = $items->count();
            $passed = $items->where('total', '>=', 50)->count();
            $rows[] = [
                'Class' => $items->first()?->schoolClass?->display_name ?? "Class #{$cId}",
                'Entries' => $total,
                'Pass Rate' => ($total > 0 ? round(($passed / $total) * 100, 1) : 0).'%',
                'Average' => round((float) $items->avg('total'), 2),
            ];
        }

        return ['title' => 'Exam Result Pass Rate Report', 'columns' => ['Class', 'Entries', 'Pass Rate', 'Average'], 'rows' => $rows, 'summary' => ['classes' => count($rows)]];
    }
}
