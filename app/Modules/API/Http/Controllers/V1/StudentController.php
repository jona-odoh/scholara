<?php

namespace App\Modules\API\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Modules\Academics\Models\Term;
use App\Modules\API\Http\Resources\AssignmentResource;
use App\Modules\API\Http\Resources\AttendanceResource;
use App\Modules\API\Http\Resources\InvoiceResource;
use App\Modules\API\Http\Resources\ResultResource;
use App\Modules\API\Http\Resources\StudentResource;
use App\Modules\API\Http\Resources\TimetableSlotResource;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\ELearning\Services\ELearningService;
use App\Modules\Exams\Models\Result;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Portal\Services\PortalContextService;
use App\Modules\Timetable\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        protected PortalContextService $portalContext,
        protected AttendanceService $attendanceService,
        protected TimetableService $timetableService,
        protected ELearningService $eLearningService,
    ) {}

    public function children(Request $request): JsonResponse
    {
        $children = $this->portalContext->getAccessibleChildren($request->user());

        return response()->json([
            'data' => StudentResource::collection($children),
        ]);
    }

    public function attendance(Request $request, int $id): JsonResponse
    {
        $student = $this->portalContext->assertCanAccessStudent($request->user(), $id);
        $schoolId = (int) $student->school_id;
        $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $records = Attendance::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
            ->latest('date')
            ->limit(60)
            ->get();

        $percentage = $termId !== null
            ? $this->attendanceService->getAttendancePercentage((int) $student->getKey(), (int) $termId)
            : 100.0;

        return response()->json([
            'attendance_percentage' => $percentage,
            'data' => AttendanceResource::collection($records),
        ]);
    }

    public function fees(Request $request, int $id): JsonResponse
    {
        $student = $this->portalContext->assertCanAccessStudent($request->user(), $id);
        $schoolId = (int) $student->school_id;

        $invoices = Invoice::query()
            ->forSchool($schoolId)
            ->with(['items', 'term'])
            ->where('student_id', $student->getKey())
            ->where('status', '!=', 'cancelled')
            ->latest('id')
            ->get();

        return response()->json([
            'data' => InvoiceResource::collection($invoices),
        ]);
    }

    public function results(Request $request, int $id): JsonResponse
    {
        $student = $this->portalContext->assertCanAccessStudent($request->user(), $id);
        $schoolId = (int) $student->school_id;
        $termId = $request->integer('term_id')
            ?: Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $results = Result::query()
            ->forSchool($schoolId)
            ->with('subject')
            ->where('student_id', $student->getKey())
            ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
            ->where('is_published', true)
            ->orderBy('subject_id')
            ->get();

        return response()->json([
            'term_id' => $termId,
            'data' => ResultResource::collection($results),
        ]);
    }

    public function timetable(Request $request, int $id): JsonResponse
    {
        $student = $this->portalContext->assertCanAccessStudent($request->user(), $id);
        $schoolId = (int) $student->school_id;

        if ($student->class_id === null) {
            return response()->json(['data' => []]);
        }

        $grouped = $this->timetableService->getTimetableForClass((int) $student->class_id, $schoolId);
        $formatted = [];
        foreach ($grouped as $day => $slots) {
            $formatted[$day] = TimetableSlotResource::collection($slots);
        }

        return response()->json(['data' => $formatted]);
    }

    public function assignments(Request $request, int $id): JsonResponse
    {
        $student = $this->portalContext->assertCanAccessStudent($request->user(), $id);
        $items = $this->eLearningService->getStudentAssignments((int) $student->getKey());

        $data = $items->map(fn (array $row): array => [
            'assignment' => new AssignmentResource($row['assignment']),
            'status' => $row['status'],
            'score' => $row['submission']?->score,
            'feedback' => $row['submission']?->feedback,
        ])->values();

        return response()->json(['data' => $data]);
    }
}
