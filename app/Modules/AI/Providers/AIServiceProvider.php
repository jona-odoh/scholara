<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts\LLMProviderInterface;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Policies\AiInsightPolicy;
use App\Modules\AI\Services\MockLLMProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LLMProviderInterface::class, function ($app): LLMProviderInterface {
            $provider = config('ai.provider', 'mock');
            $driver = config("ai.providers.{$provider}.driver", MockLLMProvider::class);

            return $app->make($driver);
        });
    }

    public function boot(): void
    {
        Gate::policy(AiInsight::class, AiInsightPolicy::class);
    }
}
