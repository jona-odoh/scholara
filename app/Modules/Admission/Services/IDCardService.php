<?php

namespace App\Modules\Admission\Services;

use App\Modules\Admission\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class IDCardService
{
    /**
     * Generate a front-and-back Student ID Card PDF with QR code and save to
     * storage/app/id-cards/{admission_no}.pdf.
     */
    public function generate(Student $student): string
    {
        $student->loadMissing('school');
        $school = $student->school;

        $qrPayload = json_encode([
            'admission_no' => $student->admission_no,
            'school_id' => $student->school_id,
        ], JSON_THROW_ON_ERROR);

        $qrSvg = (string) QrCode::format('svg')->size(120)->margin(1)->generate($qrPayload);
        $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        $logoDataUri = $this->toImageDataUri($school?->logo_path);
        $photoDataUri = $this->toImageDataUri($student->photo_path);

        $directory = storage_path('app/id-cards');
        File::ensureDirectoryExists($directory);

        $safeAdmissionNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', $student->admission_no) ?: (string) $student->getKey();
        $fullPath = $directory.DIRECTORY_SEPARATOR."{$safeAdmissionNo}.pdf";

        $pdf = Pdf::loadView('admission::id-card', [
            'student' => $student,
            'school' => $school,
            'qrDataUri' => $qrDataUri,
            'logoDataUri' => $logoDataUri,
            'photoDataUri' => $photoDataUri,
        ])->setPaper('a5', 'portrait');

        File::put($fullPath, $pdf->output());

        $student->forceFill([
            'id_card_path' => "id-cards/{$safeAdmissionNo}.pdf",
        ])->save();

        return $fullPath;
    }

    public function getCardPath(Student $student): string
    {
        if ($student->id_card_path !== null) {
            $path = storage_path('app/'.$student->id_card_path);
            if (File::exists($path)) {
                return $path;
            }
        }

        return $this->generate($student);
    }

    protected function toImageDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $candidates = [
            storage_path('app/public/'.$relativePath),
            storage_path('app/'.$relativePath),
            public_path($relativePath),
        ];

        foreach ($candidates as $file) {
            if (File::isFile($file)) {
                $mime = File::mimeType($file) ?: 'image/png';

                return 'data:'.$mime.';base64,'.base64_encode(File::get($file));
            }
        }

        return null;
    }
}
