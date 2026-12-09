<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ReceiptService
{
    public function generate(Payment $payment): Receipt
    {
        $payment->loadMissing(['school', 'student.schoolClass', 'invoice', 'verifier', 'receipt']);

        if ($payment->receipt !== null) {
            $existingPath = $this->getFullPath($payment->receipt);
            if (File::exists($existingPath)) {
                return $payment->receipt;
            }
        }

        $receiptNo = $payment->receipt?->receipt_no ?? $this->generateUniqueReceiptNo();
        $directory = storage_path('app/receipts');
        File::ensureDirectoryExists($directory);

        $fullPath = $directory.DIRECTORY_SEPARATOR."{$receiptNo}.pdf";
        $logoDataUri = $this->toImageDataUri($payment->school?->logo_path);

        $pdf = Pdf::loadView('finance::receipt', [
            'receiptNo' => $receiptNo,
            'payment' => $payment,
            'invoice' => $payment->invoice,
            'student' => $payment->student,
            'school' => $payment->school,
            'formattedAmount' => FeeService::formatKobo((int) $payment->amount_kobo),
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a5', 'portrait');

        File::put($fullPath, $pdf->output());

        return Receipt::query()->forSchool($payment->school_id)->updateOrCreate(
            ['payment_id' => $payment->getKey()],
            [
                'school_id' => $payment->school_id,
                'receipt_no' => $receiptNo,
                'pdf_path' => "receipts/{$receiptNo}.pdf",
            ],
        );
    }

    public function getFullPath(Receipt $receipt): string
    {
        return storage_path('app/'.$receipt->pdf_path);
    }

    protected function generateUniqueReceiptNo(): string
    {
        $year = date('Y');

        do {
            $receiptNo = 'RCP-'.$year.'-'.strtoupper(Str::random(6));
        } while (Receipt::query()->withoutSchoolScope()->where('receipt_no', $receiptNo)->exists());

        return $receiptNo;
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
