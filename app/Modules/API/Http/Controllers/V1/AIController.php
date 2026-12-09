<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\AiInsightResource;
use App\Modules\API\Services\MobileApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIController extends Controller
{
    public function __construct(
        protected MobileApiService $mobileApiService,
    ) {}

    public function insights(Request $request): JsonResponse
    {
        $insights = $this->mobileApiService->getChildInsights($request->user());

        return response()->json([
            'data' => AiInsightResource::collection($insights),
        ]);
    }

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        $log = $this->mobileApiService->askScopedAI($request->user(), (string) $validated['question']);

        return response()->json([
            'data' => [
                'id' => $log->id,
                'question' => $log->question,
                'answer' => $log->answer,
                'sources' => $log->context['sources'] ?? [],
                'created_at' => $log->created_at?->toIso8601String(),
            ],
        ]);
    }
}
