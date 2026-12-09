<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaystackWebhookController extends Controller
{
    public function __construct(
        protected PaystackService $paystackService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $processed = $this->paystackService->handleWebhook(
            rawPayload: $request->getContent(),
            signature: $request->header('x-paystack-signature'),
        );

        return response()->json(['processed' => $processed]);
    }
}
