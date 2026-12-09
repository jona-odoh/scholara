<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Http\Requests\ScanAttendanceRequest;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
    ) {}

    public function scan(ScanAttendanceRequest $request): JsonResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $attendance = $this->attendanceService->scanQrAttendance(
            qr: $request->string('qr')->toString(),
            status: $request->string('status', 'present')->toString(),
            teacher: $teacher,
            date: $request->input('date'),
        );

        $attendance->loadMissing('student');

        return response()->json([
            'student_name' => $attendance->student?->full_name,
            'admission_no' => $attendance->student?->admission_no,
            'status' => $attendance->status,
            'date' => $attendance->date?->toDateString(),
        ]);
    }
}
