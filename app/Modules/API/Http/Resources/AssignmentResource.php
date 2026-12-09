<?php

namespace App\Modules\API\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'instructions' => $this->instructions,
            'subject' => $this->whenLoaded('subject', fn () => $this->subject?->name),
            'due_date' => $this->due_date?->toIso8601String(),
            'max_score' => (int) $this->max_score,
        ];
    }
}
