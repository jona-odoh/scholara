<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected CommunicationService $communicationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notifications = AppNotification::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->limit(30)
            ->get();

        $unreadCount = AppNotification::query()
            ->where('user_id', $user->getKey())
            ->where('is_read', false)
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notification = $this->communicationService->markNotificationRead($id, $user);

        return response()->json([
            'data' => $notification,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $unreadCount = AppNotification::query()
            ->forSchool((int) $user->school_id)
            ->where('user_id', $user->getKey())
            ->where('is_read', false)
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
        ]);
    }
}
