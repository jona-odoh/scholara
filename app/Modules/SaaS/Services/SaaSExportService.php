<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use ZipArchive;

class SaaSExportService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * 1-click tenant CSV export: exports students, invoices, payments, and attendance to a CSV ZIP in SchoolStorage.
     */
    public function exportSchoolData(int $schoolId): string
    {
        $backupsDir = $this->storageService->getPath($schoolId, 'backups');
        $zipPath = $backupsDir.'tenant-export-'.now()->format('Y-m-d-His').'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Unable to create export archive at {$zipPath}.");
        }

        // 1. Students CSV
        $students = Student::query()->forSchool($schoolId)->get();
        $zip->addFromString('students.csv', $this->buildCsv(
            ['id', 'admission_no', 'first_name', 'last_name', 'gender', 'status', 'student_category'],
            $students->map(fn (Student $s): array => [$s->id, $s->admission_no, $s->first_name, $s->last_name, $s->gender, $s->status, $s->student_category ?? 'day'])->all(),
        ));

        // 2. Invoices CSV
        $invoices = Invoice::query()->forSchool($schoolId)->get();
        $zip->addFromString('invoices.csv', $this->buildCsv(
            ['id', 'invoice_no', 'student_id', 'total_kobo', 'discount_kobo', 'paid_kobo', 'balance_kobo', 'status'],
            $invoices->map(fn (Invoice $i): array => [$i->id, $i->invoice_no, $i->student_id, $i->total_kobo, $i->discount_kobo, $i->paid_kobo, $i->balance_kobo, $i->status])->all(),
        ));

        // 3. Payments CSV
        $payments = Payment::query()->forSchool($schoolId)->get();
        $zip->addFromString('payments.csv', $this->buildCsv(
            ['id', 'reference', 'invoice_id', 'student_id', 'amount_kobo', 'method', 'status', 'paid_at'],
            $payments->map(fn (Payment $p): array => [$p->id, $p->reference, $p->invoice_id, $p->student_id, $p->amount_kobo, $p->method, $p->status, $p->paid_at?->toIso8601String()])->all(),
        ));

        // 4. Attendance CSV
        $attendance = Attendance::query()->forSchool($schoolId)->get();
        $zip->addFromString('attendance.csv', $this->buildCsv(
            ['id', 'student_id', 'class_id', 'date', 'status'],
            $attendance->map(fn (Attendance $a): array => [$a->id, $a->student_id, $a->class_id, $a->date?->toDateString(), $a->status])->all(),
        ));

        $zip->close();

        return $zipPath;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    protected function buildCsv(array $headers, array $rows): string
    {
        $lines = [implode(',', $headers)];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map(fn (mixed $v): string => '"'.str_replace('"', '""', (string) $v).'"', $row));
        }

        return implode("\n", $lines);
    }
}
