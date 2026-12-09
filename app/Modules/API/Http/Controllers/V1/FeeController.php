<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\InvoiceResource;
use App\Modules\API\Services\MobileApiService;
use App\Modules\Finance\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function __construct(
        protected MobileApiService $mobileApiService,
        protected ReceiptService $receiptService,
    ) {}

    public function show(Request $request, int $invoice): JsonResponse
    {
        $model = $this->mobileApiService->getAuthorizedInvoice($request->user(), $invoice);

        return response()->json([
            'data' => new InvoiceResource($model),
        ]);
    }

    public function pay(Request $request, int $invoice): JsonResponse
    {
        $validated = $request->validate([
            'amount_kobo' => ['nullable', 'integer', 'min:100'],
        ]);

        $paymentInit = $this->mobileApiService->initiateFeePayment(
            user: $request->user(),
            invoiceId: $invoice,
            amountKobo: isset($validated['amount_kobo']) ? (int) $validated['amount_kobo'] : null,
        );

        return response()->json([
            'data' => [
                'authorization_url' => $paymentInit['authorization_url'] ?? null,
                'reference' => $paymentInit['reference'] ?? null,
            ],
        ]);
    }

    public function receipt(Request $request, int $invoice): JsonResponse
    {
        $model = $this->mobileApiService->getAuthorizedInvoice($request->user(), $invoice);
        $verifiedPayment = $model->payments->where('status', 'verified')->sortByDesc('verified_at')->first();

        if ($verifiedPayment === null) {
            return response()->json([
                'message' => 'No verified payment found for this invoice.',
            ], 404);
        }

        $receipt = $verifiedPayment->receipt ?? $this->receiptService->generate($verifiedPayment);

        return response()->json([
            'data' => [
                'receipt_no' => $receipt->receipt_no,
                'payment_id' => $verifiedPayment->id,
                'amount_kobo' => (int) $verifiedPayment->amount_kobo,
                'download_url' => route('portal.receipts.download', $verifiedPayment->id),
            ],
        ]);
    }
}
