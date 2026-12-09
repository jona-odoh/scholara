<?php

namespace App\Modules\API\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->whenLoaded('subject', fn () => $this->subject?->name),
            'ca1' => $this->ca1 !== null ? (float) $this->ca1 : null,
            'ca2' => $this->ca2 !== null ? (float) $this->ca2 : null,
            'exam' => $this->exam !== null ? (float) $this->exam : null,
            'total' => (float) $this->total,
            'grade' => $this->grade,
            'position' => $this->position,
            'remark' => $this->remark,
            'is_published' => (bool) $this->is_published,
        ];
    }
}
