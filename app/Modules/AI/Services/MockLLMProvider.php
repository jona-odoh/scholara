<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Contracts\LLMProviderInterface;

class MockLLMProvider implements LLMProviderInterface
{
    /**
     * Deterministic mock implementation — returns grounded fallback text without external API calls.
     *
     * @param  array<string, mixed>  $context
     * @return array{answer: string, tokens_used: int}
     */
    public function complete(string $prompt, array $context = []): array
    {
        $answer = $context['deterministic_answer']
            ?? 'I can help with student count, fees owed, attendance today, and top performers. Try asking: "How many students do we have?" or "How much fees are owed?"';

        $tokens = max(12, (int) ceil((strlen($prompt) + strlen($answer)) / 4));

        return [
            'answer' => $answer,
            'tokens_used' => $tokens,
        ];
    }
}
