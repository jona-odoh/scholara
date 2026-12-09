<?php

namespace App\Modules\API\Http\Resources;

use App\Modules\Finance\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'invoice_no' => $this->invoice_no,
            'student_id' => $this->student_id,
            'term' => $this->whenLoaded('term', fn () => $this->term?->name),
            'total_kobo' => (int) $this->total_kobo,
            'discount_kobo' => (int) $this->discount_kobo,
            'paid_kobo' => (int) $this->paid_kobo,
            'balance_kobo' => (int) $this->balance_kobo,
            'formatted_total' => FeeService::formatKobo((int) $this->total_kobo),
            'formatted_balance' => FeeService::formatKobo((int) $this->balance_kobo),
            'status' => $this->status,
            'due_date' => $this->due_date?->toDateString(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'name' => $item->name,
                'amount_kobo' => (int) $item->amount_kobo,
                'formatted_amount' => FeeService::formatKobo((int) $item->amount_kobo),
            ])->values()),
        ];
    }
}
