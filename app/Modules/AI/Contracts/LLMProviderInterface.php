<?php

namespace App\Modules\AI\Contracts;

interface LLMProviderInterface
{
    /**
     * Produce a grounded response from verified context data (never hallucinate).
     *
     * @param  array<string, mixed>  $context
     * @return array{answer: string, tokens_used: int}
     */
    public function complete(string $prompt, array $context = []): array;
}
