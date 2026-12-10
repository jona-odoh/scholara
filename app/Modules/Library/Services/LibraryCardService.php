<?php

namespace App\Modules\Library\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\SaaS\Services\SchoolStorageService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class LibraryCardService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * Generate a printable Library Membership Card PDF with barcode/card number in SchoolStorage.
     */
    public function generateLibraryCard(int $studentId): string
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->with(['school', 'schoolClass'])->findOrFail($studentId);
        $schoolId = (int) $student->school_id;
        $cardNo = 'LIB-'.$schoolId.'-'.strtoupper(Str::random(6));

        $html = "<html><body style='font-family: DejaVu Sans, sans-serif; font-size: 10px;'>"
            ."<div style='border: 2px solid #1A1B4B; padding: 10px;'>"
            ."<div style='background:#1A1B4B;color:#fff;padding:5px;font-weight:bold;'>{$student->school?->name} — LIBRARY CARD</div>"
            ."<p><strong>Member:</strong> {$student->full_name}</p>"
            ."<p><strong>Admission No:</strong> {$student->admission_no} &bull; <strong>Class:</strong> ".($student->schoolClass?->display_name ?? '—').'</p>'
            ."<p><strong>Card / Barcode No:</strong> <code>{$cardNo}</code></p>"
            .'</div></body></html>';

        $pdf = Pdf::loadHTML($html)->setPaper([0, 0, 240.94, 155.91], 'landscape');
        $relative = $this->storageService->storeFile($schoolId, 'id-cards', $pdf->output(), "library-card-{$student->id}.pdf");

        return storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative));
    }
}
