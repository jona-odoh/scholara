<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\SaaS\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CertificateService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * Generate a Transfer, Testimonial, Character, or Merit Certificate PDF in SchoolStorage certificates/.
     */
    public function generateCertificate(
        int $studentId,
        string $type = 'testimonial',
        ?string $customContent = null,
        ?int $issuedBy = null,
    ): Certificate {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->with(['school', 'schoolClass'])->findOrFail($studentId);
        $schoolId = (int) $student->school_id;
        $certNo = 'CERT-'.strtoupper(substr($type, 0, 3)).'-'.date('Y').'-'.strtoupper(Str::random(5));

        $content = $customContent ?: match ($type) {
            'transfer' => "This is to certify that {$student->full_name} ({$student->admission_no}) was a bona fide student of {$student->school?->name} and is granted transfer in good standing.",
            'character' => "This is to certify that {$student->full_name} demonstrated exemplary moral character, discipline, and conduct throughout their stay at {$student->school?->name}.",
            'merit' => "Awarded to {$student->full_name} in recognition of outstanding academic excellence and achievement at {$student->school?->name}.",
            default => "This testimonial certifies that {$student->full_name} ({$student->admission_no}) completed their studies at {$student->school?->name} with commendable diligence.",
        };

        $pdf = Pdf::loadView('saas::pdf.certificate', [
            'school' => $student->school,
            'student' => $student,
            'type' => $type,
            'certNo' => $certNo,
            'content' => $content,
            'issuedAt' => now()->format('F d, Y'),
        ])->setPaper('a4', 'landscape');

        $filename = "cert-{$type}-{$student->getKey()}-".strtolower(Str::random(4)).'.pdf';
        $relativePath = $this->storageService->storeFile($schoolId, 'certificates', $pdf->output(), $filename);

        return Certificate::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'student_id' => $student->getKey(),
            'type' => $type,
            'certificate_no' => $certNo,
            'content' => $content,
            'issued_by' => $issuedBy ?? Auth::id(),
            'issued_at' => now(),
            'pdf_path' => $relativePath,
        ]);
    }
}
