<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\AnnouncementResource;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(
        protected PortalContextService $portalContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $child = $this->portalContext->getActiveChild($user);
        $announcements = $this->portalContext->getAnnouncementsForUser($user, $child);

        return response()->json([
            'data' => AnnouncementResource::collection($announcements),
        ]);
    }
}
