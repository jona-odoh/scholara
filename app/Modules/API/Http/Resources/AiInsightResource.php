<?php

namespace App\Modules\API\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiInsightResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'severity' => $this->severity,
            'confidence_score' => (float) $this->confidence_score,
            'is_read' => (bool) $this->is_read,
            'is_actioned' => (bool) $this->is_actioned,
            'generated_at' => $this->generated_at?->toIso8601String(),
        ];
    }
}
