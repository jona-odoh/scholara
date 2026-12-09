<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\StoreSchoolRequest;
use App\Modules\Core\Models\School;
use App\Modules\Core\Services\SchoolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolController extends Controller
{
    public function __construct(
        protected SchoolService $schoolService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $onlyActive = $request->has('active') ? $request->boolean('active') : null;

        return response()->json(
            $this->schoolService->paginate($onlyActive, $request->integer('per_page', 15)),
        );
    }

    public function store(StoreSchoolRequest $request): JsonResponse
    {
        $school = $this->schoolService->create($request->validated());

        return response()->json($school, 201);
    }

    public function show(School $school): JsonResponse
    {
        return response()->json($school->load('currentAcademicYear'));
    }
}
