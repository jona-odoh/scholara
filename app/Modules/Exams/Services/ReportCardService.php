<?php

namespace App\Modules\Exams\Services;

use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Models\Result;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ReportCardService
{
    public function generatePDF(ReportCard $reportCard): string
    {
        $reportCard->loadMissing(['school', 'student', 'term', 'schoolClass']);

        $results = Result::query()
            ->forSchool($reportCard->school_id)
            ->with('subject')
            ->where('student_id', $reportCard->student_id)
            ->where('term_id', $reportCard->term_id)
            ->where('class_id', $reportCard->class_id)
            ->orderBy('subject_id')
            ->get();

        $directory = storage_path('app/report-cards');
        File::ensureDirectoryExists($directory);

        $safeAdmissionNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $reportCard->student->admission_no) ?: (string) $reportCard->student_id;
        $safeTerm = Str::slug((string) $reportCard->term->name) ?: (string) $reportCard->term_id;
        $filename = "{$safeAdmissionNo}-{$safeTerm}.pdf";
        $fullPath = $directory.DIRECTORY_SEPARATOR.$filename;

        $pdf = Pdf::loadView('exams::report-card', [
            'reportCard' => $reportCard,
            'school' => $reportCard->school,
            'student' => $reportCard->student,
            'term' => $reportCard->term,
            'schoolClass' => $reportCard->schoolClass,
            'results' => $results,
            'logoDataUri' => $this->toImageDataUri($reportCard->school?->logo_path),
            'photoDataUri' => $this->toImageDataUri($reportCard->student?->photo_path),
        ])->setPaper('a4', 'portrait');

        File::put($fullPath, $pdf->output());

        $reportCard->forceFill([
            'pdf_path' => "report-cards/{$filename}",
        ])->save();

        return $fullPath;
    }

    public function getFullPath(ReportCard $reportCard): string
    {
        if ($reportCard->pdf_path !== null) {
            $path = storage_path('app/'.$reportCard->pdf_path);
            if (File::exists($path)) {
                return $path;
            }
        }

        return $this->generatePDF($reportCard);
    }

    protected function toImageDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        foreach ([storage_path('app/public/'.$relativePath), storage_path('app/'.$relativePath), public_path($relativePath)] as $file) {
            if (File::isFile($file)) {
                $mime = File::mimeType($file) ?: 'image/png';

                return 'data:'.$mime.';base64,'.base64_encode(File::get($file));
            }
        }

        return null;
    }
}
