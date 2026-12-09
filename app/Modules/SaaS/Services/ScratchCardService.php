<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\ScratchCard;
use App\Modules\SaaS\Models\ScratchCardBatch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScratchCardService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Generate a batch of unique 12-digit scratch card PINs in integer kobo.
     */
    public function generateBatch(
        int $schoolId,
        int $quantity,
        int $valueKobo,
        ?int $createdBy = null,
        int $expiryDays = 365,
    ): ScratchCardBatch {
        if ($quantity < 1 || $quantity > 5000) {
            throw ValidationException::withMessages([
                'quantity' => ['Batch quantity must be between 1 and 5,000 cards.'],
            ]);
        }

        if ($valueKobo <= 0) {
            throw ValidationException::withMessages([
                'value_kobo' => ['Card value in kobo must be greater than zero.'],
            ]);
        }

        return DB::transaction(function () use ($schoolId, $quantity, $valueKobo, $createdBy, $expiryDays): ScratchCardBatch {
            $batchNo = 'BCH-'.date('Ymd').'-'.strtoupper(Str::random(5));
            $creatorId = $createdBy ?? Auth::id();
            $expiresAt = now()->addDays($expiryDays);

            $batch = ScratchCardBatch::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'batch_no' => $batchNo,
                'quantity' => $quantity,
                'value_kobo' => $valueKobo,
                'total_value_kobo' => $quantity * $valueKobo,
                'created_by' => $creatorId,
            ]);

            $generatedPins = [];
            $rows = [];
            $now = now();

            for ($i = 1; $i <= $quantity; $i++) {
                do {
                    $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
                        .str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                } while (
                    isset($generatedPins[$pin])
                    || ScratchCard::query()->withoutSchoolScope()->where('pin_code', $pin)->exists()
                );

                $generatedPins[$pin] = true;
                $serial = 'SER-'.$schoolId.'-'.strtoupper(Str::random(6)).'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);

                $rows[] = [
                    'school_id' => $schoolId,
                    'batch_no' => $batchNo,
                    'pin_code' => $pin,
                    'serial_no' => $serial,
                    'value_kobo' => $valueKobo,
                    'status' => 'unused',
                    'generated_by' => $creatorId,
                    'expires_at' => $expiresAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                ScratchCard::query()->insert($chunk);
            }

            return $batch;
        });
    }

    /**
     * Validate and redeem a scratch card PIN for a student (unused/active -> depleted).
     *
     * @throws ValidationException
     */
    public function validatePin(string $pinCode, int $studentId, bool $markDepleted = true): ScratchCard
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        /** @var ScratchCard|null $card */
        $card = ScratchCard::query()
            ->forSchool($schoolId)
            ->where('pin_code', trim($pinCode))
            ->first();

        if ($card === null) {
            throw ValidationException::withMessages([
                'pin_code' => ['Invalid scratch card PIN.'],
            ]);
        }

        if ($card->status === 'depleted') {
            throw ValidationException::withMessages([
                'pin_code' => ['This scratch card PIN has already been depleted.'],
            ]);
        }

        if ($card->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'pin_code' => ['This scratch card PIN has expired.'],
            ]);
        }

        if ($card->used_by_student_id !== null && (int) $card->used_by_student_id !== $studentId) {
            throw ValidationException::withMessages([
                'pin_code' => ['This scratch card PIN is already bound to another student.'],
            ]);
        }

        $card->update([
            'status' => $markDepleted ? 'depleted' : 'active',
            'used_by_student_id' => $studentId,
            'used_at' => now(),
        ]);

        return $card->refresh();
    }

    /**
     * Return Bursar scratch card inventory & realized sales (pure integer kobo).
     *
     * @return array{
     *     total_cards: int,
     *     unused_stock: int,
     *     active_tokens: int,
     *     depleted_cards: int,
     *     realized_sales_kobo: int,
     *     total_stock_value_kobo: int
     * }
     */
    public function getInventory(int $schoolId): array
    {
        $base = ScratchCard::query()->forSchool($schoolId);

        $unused = (clone $base)->where('status', 'unused')->count();
        $active = (clone $base)->where('status', 'active')->count();
        $depleted = (clone $base)->where('status', 'depleted')->count();
        $realizedSalesKobo = (int) (clone $base)->where('status', 'depleted')->sum('value_kobo');
        $totalStockValueKobo = (int) (clone $base)->sum('value_kobo');

        return [
            'total_cards' => $unused + $active + $depleted,
            'unused_stock' => $unused,
            'active_tokens' => $active,
            'depleted_cards' => $depleted,
            'realized_sales_kobo' => $realizedSalesKobo,
            'total_stock_value_kobo' => $totalStockValueKobo,
        ];
    }
}
