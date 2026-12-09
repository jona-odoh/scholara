<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\API\Http\Resources\TimetableSlotResource;
use App\Modules\Portal\Services\PortalContextService;
use App\Modules\Timetable\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function __construct(
        protected PortalContextService $portalContext,
        protected TimetableService $timetableService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $child = $this->portalContext->getActiveChild($user);

        if ($child === null || $child->class_id === null) {
            return response()->json(['data' => []]);
        }

        $grouped = $this->timetableService->getTimetableForClass((int) $child->class_id, (int) $user->school_id);
        $formatted = [];
        foreach ($grouped as $day => $slots) {
            $formatted[$day] = TimetableSlotResource::collection($slots);
        }

        return response()->json(['data' => $formatted]);
    }
}
