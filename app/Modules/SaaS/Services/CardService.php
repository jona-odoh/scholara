<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Models\IdCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class CardService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * Generate an 85x55mm Student ID Card PDF with QR code stored in the school's isolated id-cards/ folder.
     */
    public function generateStudentIDCard(int $studentId): IdCard
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->with(['school', 'schoolClass'])->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        $cardNo = 'IDC-'.$schoolId.'-'.strtoupper(Str::random(6));
        $qrData = json_encode([
            'admission_no' => $student->admission_no,
            'school_id' => $schoolId,
        ]);

        $pdf = Pdf::loadView('saas::pdf.id-card', [
            'school' => $student->school,
            'fullName' => $student->full_name,
            'codeLabel' => 'Admission No',
            'codeValue' => $student->admission_no,
            'subtitle' => $student->schoolClass?->display_name ?? 'Student',
            'bloodGroup' => $student->blood_group ?? 'N/A',
            'emergency' => $student->emergency_contact_phone ?? 'N/A',
            'cardNo' => $cardNo,
            'qrData' => $qrData,
        ])->setPaper([0, 0, 240.94, 155.91], 'landscape'); // 85mm x 55mm

        $filename = 'student-'.preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $student->admission_no).'-'.strtolower(Str::random(4)).'.pdf';
        $relativePath = $this->storageService->storeFile($schoolId, 'id-cards', $pdf->output(), $filename);

        return IdCard::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_type' => 'student',
            'user_id' => $student->getKey(),
            'card_no' => $cardNo,
            'qr_data' => (string) $qrData,
            'template' => 'default',
            'issued_at' => now(),
            'expires_at' => now()->addYear(),
            'status' => 'active',
            'pdf_path' => $relativePath,
        ]);
    }

    /**
     * Generate a Staff ID Card PDF stored in the school's isolated id-cards/ folder.
     */
    public function generateStaffIDCard(int $userId): IdCard
    {
        /** @var User $staff */
        $staff = User::query()->withoutSchoolScope()->with('school')->findOrFail($userId);
        $schoolId = (int) $staff->school_id;

        $cardNo = 'STF-IDC-'.$schoolId.'-'.strtoupper(Str::random(6));
        $qrData = json_encode([
            'staff_id' => $staff->getKey(),
            'email' => $staff->email,
            'school_id' => $schoolId,
        ]);

        $pdf = Pdf::loadView('saas::pdf.id-card', [
            'school' => $staff->school,
            'fullName' => $staff->name,
            'codeLabel' => 'Staff ID',
            'codeValue' => 'STF-'.$staff->getKey(),
            'subtitle' => 'Staff Member',
            'bloodGroup' => 'N/A',
            'emergency' => $staff->phone ?? 'N/A',
            'cardNo' => $cardNo,
            'qrData' => $qrData,
        ])->setPaper([0, 0, 240.94, 155.91], 'landscape');

        $filename = "staff-{$staff->getKey()}-".strtolower(Str::random(4)).'.pdf';
        $relativePath = $this->storageService->storeFile($schoolId, 'id-cards', $pdf->output(), $filename);

        return IdCard::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_type' => 'staff',
            'user_id' => $staff->getKey(),
            'card_no' => $cardNo,
            'qr_data' => (string) $qrData,
            'template' => 'default',
            'issued_at' => now(),
            'expires_at' => now()->addYear(),
            'status' => 'active',
            'pdf_path' => $relativePath,
        ]);
    }

    /**
     * Generate an Exam Admit Card PDF with Hall & Seat Number (Class + Roll).
     */
    public function generateAdmitCard(int $studentId, string $examTitle = 'Term Examination', string $hall = 'Main Examination Hall'): string
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->with(['school', 'schoolClass'])->findOrFail($studentId);
        $schoolId = (int) $student->school_id;
        $seatNo = strtoupper(str_replace(' ', '', (string) ($student->schoolClass?->display_name ?? 'GEN'))).'-'.str_pad((string) $student->getKey(), 3, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('saas::pdf.admit-card', [
            'school' => $student->school,
            'student' => $student,
            'examTitle' => $examTitle,
            'hall' => $hall,
            'seatNo' => $seatNo,
        ])->setPaper('a5', 'landscape');

        $filename = "admit-{$student->getKey()}-".strtolower(Str::random(4)).'.pdf';
        $relativePath = $this->storageService->storeFile($schoolId, 'id-cards', $pdf->output(), $filename);

        return storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    }
}
