<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scholara AI Provider Configuration
    |--------------------------------------------------------------------------
    |
    | Currently defaults to 'mock' (deterministic rule-based provider).
    | Ready to swap in 'openai' or 'gemini' via LLMProviderInterface later.
    |
    */
    'provider' => env('SCHOLARA_AI_PROVIDER', 'mock'),

    'providers' => [
        'mock' => [
            'driver' => \App\Modules\AI\Services\MockLLMProvider::class,
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        ],
    ],
];
