<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\StoreAcademicYearRequest;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Services\AcademicYearService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class AcademicYearController extends Controller
{
    public function __construct(
        protected AcademicYearService $academicYearService,
        protected TenantContext $tenantContext,
    ) {}

    public function index(): JsonResponse
    {
        $schoolId = $this->tenantContext->getSchoolId();

        abort_if($schoolId === null, 422, 'Active school context is required.');

        return response()->json(
            $this->academicYearService->listForSchool($schoolId),
        );
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $schoolId = $this->tenantContext->getSchoolId() ?? $request->integer('school_id');

        abort_if(! $schoolId, 422, 'Active school context is required.');

        $academicYear = $this->academicYearService->create($schoolId, $request->validated());

        return response()->json($academicYear, 201);
    }

    public function setCurrent(AcademicYear $academicYear): JsonResponse
    {
        $updated = $this->academicYearService->setCurrent($academicYear);

        return response()->json($updated);
    }
}
