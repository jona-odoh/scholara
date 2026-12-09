<?php

use App\Modules\Communication\Services\TermiiService;
use Illuminate\Validation\ValidationException;

it('mocks Termii SMS & balance in testing and rejects invalid Nigerian phone numbers', function (): void {
    $termii = app(TermiiService::class);

    expect($termii->normalizeNigerianPhone('08031234567'))->toBe('+2348031234567')
        ->and($termii->normalizeNigerianPhone('2348031234567'))->toBe('+2348031234567')
        ->and($termii->normalizeNigerianPhone('+2348031234567'))->toBe('+2348031234567');

    $smsResult = $termii->sendSms('08031234567', 'Test SMS');
    expect($smsResult['status'])->toBe('sent')
        ->and($smsResult['message_id'])->toStartWith('TRM-MOCK-');

    $balance = $termii->getBalance();
    expect($balance['currency'])->toBe('NGN')
        ->and($balance['balance'])->toBeGreaterThan(0);

    // Invalid phone rejected
    expect(fn () => $termii->sendSms('12345', 'Should fail'))
        ->toThrow(ValidationException::class);
});
