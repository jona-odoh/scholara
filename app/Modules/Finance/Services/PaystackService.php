<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaystackService
{
    /**
     * Initialize a Paystack transaction for an invoice (amount in integer kobo).
     * Mocked automatically in the testing environment.
     *
     * @return array{authorization_url: string, reference: string, access_code: string}
     */
    public function initializePayment(
        Invoice $invoice,
        int $amountKobo,
        string $email,
        string $callbackUrl,
    ): array {
        $reference = 'PSK-'.date('Y').'-'.strtoupper(Str::random(8));

        if (app()->environment('testing')) {
            return [
                'authorization_url' => "https://checkout.paystack.com/mock/{$reference}",
                'reference' => $reference,
                'access_code' => 'mock_'.strtolower(Str::random(10)),
            ];
        }

        $baseUrl = rtrim((string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');
        $secret = (string) config('services.paystack.secret');

        $response = Http::withToken($secret)
            ->acceptJson()
            ->post("{$baseUrl}/transaction/initialize", [
                'email' => $email,
                'amount' => $amountKobo,
                'reference' => $reference,
                'callback_url' => $callbackUrl,
                'metadata' => [
                    'invoice_id' => $invoice->getKey(),
                    'invoice_no' => $invoice->invoice_no,
                    'school_id' => $invoice->school_id,
                ],
            ]);

        $response->throw();
        $data = $response->json('data', []);

        return [
            'authorization_url' => (string) ($data['authorization_url'] ?? ''),
            'reference' => (string) ($data['reference'] ?? $reference),
            'access_code' => (string) ($data['access_code'] ?? ''),
        ];
    }

    /**
     * Verify a Paystack transaction by reference.
     * Mocked automatically in the testing environment.
     *
     * @return array{status: bool, transaction_status: string, reference: string, data: array<string, mixed>}
     */
    public function verifyPayment(string $reference): array
    {
        if (app()->environment('testing')) {
            $isSuccess = ! str_starts_with($reference, 'FAIL_');

            return [
                'status' => $isSuccess,
                'transaction_status' => $isSuccess ? 'success' : 'failed',
                'reference' => $reference,
                'data' => [
                    'status' => $isSuccess ? 'success' : 'failed',
                    'reference' => $reference,
                ],
            ];
        }

        $baseUrl = rtrim((string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');
        $secret = (string) config('services.paystack.secret');

        $response = Http::withToken($secret)
            ->acceptJson()
            ->get("{$baseUrl}/transaction/verify/{$reference}");

        $response->throw();
        $body = $response->json();
        $txStatus = (string) ($body['data']['status'] ?? 'failed');

        return [
            'status' => (bool) ($body['status'] ?? false) && $txStatus === 'success',
            'transaction_status' => $txStatus,
            'reference' => $reference,
            'data' => (array) ($body['data'] ?? []),
        ];
    }

    /**
     * Validate Paystack HMAC SHA-512 webhook signature and verify matching payment on charge.success.
     *
     * @throws ValidationException
     */
    public function handleWebhook(string $rawPayload, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret');
        $expected = hash_hmac('sha512', $rawPayload, $secret);

        if (! $signature || ! hash_equals($expected, $signature)) {
            throw ValidationException::withMessages([
                'signature' => ['Invalid Paystack webhook signature.'],
            ]);
        }

        $payload = json_decode($rawPayload, true);
        if (! is_array($payload)) {
            return false;
        }

        if (($payload['event'] ?? null) !== 'charge.success') {
            return false;
        }

        $reference = $payload['data']['reference'] ?? null;
        if (! is_string($reference) || $reference === '') {
            return false;
        }

        $payment = Payment::query()
            ->withoutSchoolScope()
            ->where('reference', $reference)
            ->first();

        if ($payment === null) {
            return false;
        }

        if ($payment->status !== 'verified') {
            app(FeeService::class)->verifyPayment($payment->getKey());
        }

        return true;
    }
}
