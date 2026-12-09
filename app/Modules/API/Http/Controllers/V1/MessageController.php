<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\MessageResource;
use App\Modules\API\Services\MobileApiService;
use App\Modules\Communication\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(
        protected MobileApiService $mobileApiService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = (int) $user->school_id;

        $messages = Message::query()
            ->forSchool($schoolId)
            ->with(['sender', 'receiver'])
            ->where(function ($q) use ($user): void {
                $q->where('sender_id', $user->getKey())
                    ->orWhere('receiver_id', $user->getKey());
            })
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => MessageResource::collection($messages),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => ['required', 'integer'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = $this->mobileApiService->sendMessage(
            sender: $request->user(),
            receiverId: (int) $validated['receiver_id'],
            body: (string) $validated['body'],
            subject: $validated['subject'] ?? null,
        );

        return response()->json([
            'data' => new MessageResource($message->load(['sender', 'receiver'])),
        ], 201);
    }
}
