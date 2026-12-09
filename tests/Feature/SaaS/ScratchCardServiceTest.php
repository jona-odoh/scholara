<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\ScratchCard;
use App\Modules\SaaS\Services\ScratchCardService;
use Illuminate\Validation\ValidationException;

it('generates unique scratch card pins, validates and depletes pins, and computes inventory math accurately', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['created_by' => $admin->id]);

    $service = app(ScratchCardService::class);
    $batch = $service->generateBatch($school->id, 10, 200000, $admin->id);

    $cards = ScratchCard::query()->forSchool($school->id)->where('batch_no', $batch->batch_no)->get();
    expect($cards)->toHaveCount(10)
        ->and($cards->pluck('pin_code')->unique()->count())->toBe(10);

    // Redeem 2 cards
    $service->validatePin($cards[0]->pin_code, $student->id, markDepleted: true);
    $service->validatePin($cards[1]->pin_code, $student->id, markDepleted: false); // active

    // Re-using depleted card throws
    expect(fn () => $service->validatePin($cards[0]->pin_code, $student->id))
        ->toThrow(ValidationException::class);

    $inv = $service->getInventory($school->id);
    expect($inv['unused_stock'])->toBe(8)
        ->and($inv['active_tokens'])->toBe(1)
        ->and($inv['depleted_cards'])->toBe(1)
        ->and($inv['unused_stock'] + $inv['active_tokens'] + $inv['depleted_cards'])->toBe(10)
        ->and($inv['realized_sales_kobo'])->toBe(200000)
        ->and($inv['total_stock_value_kobo'])->toBe(2000000);
});
