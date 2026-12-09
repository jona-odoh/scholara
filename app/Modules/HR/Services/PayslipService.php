<?php

namespace App\Modules\HR\Services;

use App\Modules\HR\Models\Payroll;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

class PayslipService
{
    public function generate(Payroll $payroll): string
    {
        $payroll->loadMissing(['school', 'staff', 'staffProfile']);

        $staffNo = $payroll->staffProfile?->staff_no ?? 'STF-'.$payroll->user_id;
        $safeStaffNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', $staffNo) ?: (string) $payroll->user_id;
        $safeMonth = preg_replace('/[^0-9\-]/', '', $payroll->month) ?: date('Y-m');

        $directory = storage_path('app/payslips');
        File::ensureDirectoryExists($directory);

        $filename = "{$safeStaffNo}-{$safeMonth}.pdf";
        $fullPath = $directory.DIRECTORY_SEPARATOR.$filename;

        $pdf = Pdf::loadView('hr::payslip', [
            'payroll' => $payroll,
            'school' => $payroll->school,
            'staff' => $payroll->staff,
            'profile' => $payroll->staffProfile,
            'staffNo' => $staffNo,
            'logoDataUri' => $this->toImageDataUri($payroll->school?->logo_path),
        ])->setPaper('a5', 'portrait');

        File::put($fullPath, $pdf->output());

        $payroll->forceFill([
            'payslip_pdf_path' => "payslips/{$filename}",
        ])->save();

        return $fullPath;
    }

    public function getFullPath(Payroll $payroll): string
    {
        if ($payroll->payslip_pdf_path !== null) {
            $path = storage_path('app/'.$payroll->payslip_pdf_path);
            if (File::exists($path)) {
                return $path;
            }
        }

        return $this->generate($payroll);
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
