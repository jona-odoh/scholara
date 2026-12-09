<?php

namespace App\Modules\Admission\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admission\Http\Requests\StoreApplicationRequest;
use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function __construct(
        protected AdmissionService $admissionService,
        protected TenantContext $tenantContext,
    ) {}

    public function create(): View
    {
        $schools = School::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admission::apply', [
            'schools' => $schools,
        ]);
    }

    public function store(StoreApplicationRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        if (empty($validated['school_id'])) {
            $validated['school_id'] = $this->tenantContext->getSchoolId()
                ?? School::query()->where('is_active', true)->value('id');
        }

        abort_if(empty($validated['school_id']), 422, 'No active school available for admission.');

        $application = $this->admissionService->submitApplication(
            data: $validated,
            uploadedFiles: $request->file('documents', []),
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Application submitted successfully.',
                'data' => $application,
            ], 201);
        }

        return redirect()
            ->route('admission.status', [
                'application' => $application->getKey(),
                'phone' => $application->guardian_phone,
                'ref' => $application->reference_code,
            ])
            ->with('status_message', "Application submitted! Your reference code is {$application->reference_code}.");
    }

    public function show(Request $request, int $application): View|JsonResponse
    {
        $record = Application::query()
            ->withoutSchoolScope()
            ->with('school')
            ->findOrFail($application);

        $phone = trim((string) $request->query('phone', ''));
        $ref = trim((string) $request->query('ref', ''));

        $verified = $phone !== ''
            && $ref !== ''
            && $record->guardian_phone === $phone
            && strcasecmp((string) $record->reference_code, $ref) === 0;

        if ($request->expectsJson()) {
            abort_unless($verified, 403, 'Invalid guardian phone or reference code.');

            return response()->json([
                'reference_code' => $record->reference_code,
                'applicant_name' => $record->full_name,
                'class_applying_for' => $record->class_applying_for,
                'status' => $record->status,
                'applied_at' => $record->applied_at,
            ]);
        }

        return view('admission::status', [
            'application' => $record,
            'verified' => $verified,
            'phone' => $phone,
            'ref' => $ref,
        ]);
    }
}
