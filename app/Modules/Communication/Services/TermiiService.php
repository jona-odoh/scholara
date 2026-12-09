<?php

namespace App\Modules\Communication\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TermiiService
{
    /**
     * Validate and normalize a Nigerian phone number to +234XXXXXXXXXX format.
     *
     * @throws ValidationException
     */
    public function normalizeNigerianPhone(string $phone): string
    {
        $cleaned = preg_replace('/[\s\-\(\)]/', '', trim($phone)) ?? '';

        if (preg_match('/^0([789][01]\d{8})$/', $cleaned, $m)) {
            return '+234'.$m[1];
        }

        if (preg_match('/^234([789][01]\d{8})$/', $cleaned, $m)) {
            return '+234'.$m[1];
        }

        if (preg_match('/^\+234([789][01]\d{8})$/', $cleaned, $m)) {
            return '+234'.$m[1];
        }

        throw ValidationException::withMessages([
            'phone' => ["Invalid Nigerian phone number '{$phone}'. Expected 080..., 23480..., or +23480... format."],
        ]);
    }

    /**
     * Send an SMS via Termii API (mocked automatically in testing environment).
     *
     * @return array{status: string, message_id: string, cost_kobo: int, raw: array<string, mixed>}
     *
     * @throws ValidationException
     */
    public function sendSms(string $phone, string $message): array
    {
        $normalized = $this->normalizeNigerianPhone($phone);

        if (app()->environment('testing')) {
            return [
                'status' => 'sent',
                'message_id' => 'TRM-MOCK-'.strtoupper(Str::random(10)),
                'cost_kobo' => 400, // ₦4.00 per SMS unit
                'raw' => [
                    'code' => 'ok',
                    'to' => $normalized,
                    'message' => 'Successfully Sent (Mock)',
                ],
            ];
        }

        $baseUrl = rtrim((string) config('services.termii.base_url', 'https://api.ng.termii.com/api'), '/');
        $apiKey = (string) config('services.termii.api_key');
        $senderId = (string) config('services.termii.sender_id', 'Scholara');

        $response = Http::acceptJson()->post("{$baseUrl}/sms/send", [
            'to' => ltrim($normalized, '+'),
            'from' => $senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => 'generic',
            'api_key' => $apiKey,
        ]);

        if (! $response->successful()) {
            return [
                'status' => 'failed',
                'message_id' => '',
                'cost_kobo' => 0,
                'raw' => [
                    'error' => $response->body(),
                ],
            ];
        }

        $body = (array) $response->json();

        return [
            'status' => 'sent',
            'message_id' => (string) ($body['message_id'] ?? ''),
            'cost_kobo' => 400,
            'raw' => $body,
        ];
    }

    /**
     * Retrieve Termii wallet balance (mocked in testing environment).
     *
     * @return array{currency: string, balance: float}
     */
    public function getBalance(): array
    {
        if (app()->environment('testing')) {
            return [
                'currency' => 'NGN',
                'balance' => 25000.00,
            ];
        }

        $baseUrl = rtrim((string) config('services.termii.base_url', 'https://api.ng.termii.com/api'), '/');
        $apiKey = (string) config('services.termii.api_key');

        $response = Http::acceptJson()->get("{$baseUrl}/get-balance", [
            'api_key' => $apiKey,
        ]);

        $response->throw();
        $body = (array) $response->json();

        return [
            'currency' => (string) ($body['currency'] ?? 'NGN'),
            'balance' => (float) ($body['balance'] ?? 0.0),
        ];
    }
}
