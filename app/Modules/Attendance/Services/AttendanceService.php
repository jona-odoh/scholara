<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Jobs\NotifyParentJob;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Models\Leave;
use App\Modules\Attendance\Models\StaffAttendance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AttendanceService
{
    public const VALID_STATUSES = ['present', 'absent', 'late', 'excused'];

    public const VALID_STAFF_STATUSES = ['present', 'absent', 'late', 'on_leave'];

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Mark attendance in bulk for a class on a specific date.
     * Upserts per student, validates date is not in the future and students
     * belong to the class, and dispatches NotifyParentJob for absent/late.
     *
     * @param  array<int|string, string>  $studentStatuses  [student_id => status]
     *
     * @throws ValidationException
     */
    public function markBulk(int $classId, string $date, array $studentStatuses, ?int $markedBy = null): int
    {
        $normalizedDate = $this->assertDateNotInFuture($date);

        /** @var SchoolClass $schoolClass */
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;
        $term = $this->resolveCurrentTerm($schoolId);
        $markerId = $markedBy ?? Auth::id();

        $notifyQueue = [];

        $count = DB::transaction(function () use ($schoolId, $classId, $term, $normalizedDate, $studentStatuses, $markerId, &$notifyQueue): int {
            $processed = 0;

            foreach ($studentStatuses as $studentId => $status) {
                $studentId = (int) $studentId;

                if (! in_array($status, self::VALID_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'status' => ["Invalid attendance status '{$status}'."],
                    ]);
                }

                $student = Student::query()
                    ->forSchool($schoolId)
                    ->whereKey($studentId)
                    ->first();

                if ($student === null || (int) $student->class_id !== $classId) {
                    throw ValidationException::withMessages([
                        'student_id' => ["Student #{$studentId} does not belong to the selected class."],
                    ]);
                }

                $existing = Attendance::query()
                    ->forSchool($schoolId)
                    ->where('student_id', $studentId)
                    ->whereDate('date', $normalizedDate)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'class_id' => $classId,
                        'term_id' => $term->getKey(),
                        'status' => $status,
                        'marked_by' => $markerId,
                    ]);
                } else {
                    Attendance::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'student_id' => $studentId,
                        'date' => $normalizedDate,
                        'class_id' => $classId,
                        'term_id' => $term->getKey(),
                        'status' => $status,
                        'marked_by' => $markerId,
                    ]);
                }

                if (in_array($status, ['absent', 'late'], true)) {
                    $notifyQueue[] = [$studentId, $status, $normalizedDate];
                }

                $processed++;
            }

            return $processed;
        });

        foreach ($notifyQueue as [$studentId, $status, $recordDate]) {
            NotifyParentJob::dispatch($studentId, $status, $recordDate);
        }

        return $count;
    }

    /**
     * Mark or update a single student's attendance for a date.
     *
     * @throws ValidationException
     */
    public function markSingle(
        int $studentId,
        string $date,
        string $status,
        ?int $markedBy = null,
        ?string $notes = null,
    ): Attendance {
        $normalizedDate = $this->assertDateNotInFuture($date);

        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => ["Invalid attendance status '{$status}'."],
            ]);
        }

        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        if ($student->class_id === null) {
            throw ValidationException::withMessages([
                'class_id' => ['Student is not assigned to a class.'],
            ]);
        }

        $term = $this->resolveCurrentTerm($schoolId);

        $attendance = Attendance::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->whereDate('date', $normalizedDate)
            ->first();

        if ($attendance !== null) {
            $attendance->update([
                'class_id' => (int) $student->class_id,
                'term_id' => $term->getKey(),
                'status' => $status,
                'marked_by' => $markedBy ?? Auth::id(),
                'notes' => $notes,
            ]);
        } else {
            $attendance = Attendance::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'student_id' => $student->getKey(),
                'date' => $normalizedDate,
                'class_id' => (int) $student->class_id,
                'term_id' => $term->getKey(),
                'status' => $status,
                'marked_by' => $markedBy ?? Auth::id(),
                'notes' => $notes,
            ]);
        }

        if (in_array($status, ['absent', 'late'], true)) {
            NotifyParentJob::dispatch($student->getKey(), $status, $normalizedDate);
        }

        return $attendance->refresh();
    }

    /**
     * Mark staff attendance in bulk for a date.
     *
     * @param  array<int|string, string>  $userStatuses  [user_id => status]
     *
     * @throws ValidationException
     */
    public function markStaffBulk(string $date, array $userStatuses, ?int $markedBy = null): int
    {
        $normalizedDate = $this->assertDateNotInFuture($date);
        $markerId = $markedBy ?? Auth::id();

        return DB::transaction(function () use ($normalizedDate, $userStatuses, $markerId): int {
            $count = 0;

            foreach ($userStatuses as $userId => $status) {
                $userId = (int) $userId;

                if (! in_array($status, self::VALID_STAFF_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'status' => ["Invalid staff attendance status '{$status}'."],
                    ]);
                }

                $user = User::query()->withoutSchoolScope()->findOrFail($userId);
                $schoolId = (int) ($user->school_id ?? $this->tenantContext->getSchoolId());

                $existingStaff = StaffAttendance::query()
                    ->forSchool($schoolId)
                    ->where('user_id', $userId)
                    ->whereDate('date', $normalizedDate)
                    ->first();

                if ($existingStaff !== null) {
                    $existingStaff->update([
                        'status' => $status,
                        'marked_by' => $markerId,
                    ]);
                } else {
                    StaffAttendance::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'user_id' => $userId,
                        'date' => $normalizedDate,
                        'status' => $status,
                        'marked_by' => $markerId,
                    ]);
                }

                $count++;
            }

            return $count;
        });
    }

    public function checkInStaff(StaffAttendance $record): StaffAttendance
    {
        $record->update([
            'check_in' => now()->format('H:i:s'),
            'status' => $record->status === 'absent' ? 'present' : $record->status,
        ]);

        return $record->refresh();
    }

    public function checkOutStaff(StaffAttendance $record): StaffAttendance
    {
        $record->update([
            'check_out' => now()->format('H:i:s'),
        ]);

        return $record->refresh();
    }

    /**
     * Request staff leave with date range and overlap validation.
     *
     * @throws ValidationException
     */
    public function requestLeave(
        int $userId,
        string $type,
        string $startDate,
        string $endDate,
        string $reason,
    ): Leave {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => ['End date must be on or after the start date.'],
            ]);
        }

        $user = User::query()->withoutSchoolScope()->findOrFail($userId);
        $schoolId = (int) ($user->school_id ?? $this->tenantContext->getSchoolId());

        $hasOverlap = Leave::query()
            ->forSchool($schoolId)
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'start_date' => ['You already have an overlapping pending or approved leave request for these dates.'],
            ]);
        }

        return Leave::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $userId,
            'type' => $type,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'reason' => $reason,
            'status' => 'pending',
        ]);
    }

    /**
     * @throws AuthorizationException
     */
    public function approveLeave(Leave $leave, User $approver): Leave
    {
        $allowed = $this->tenantContext->runFor(
            (int) $leave->school_id,
            fn (): bool => Gate::forUser($approver)->allows('approve', $leave),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only an Admin or HOD can approve leave requests.');
        }

        $leave->update([
            'status' => 'approved',
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);

        return $leave->refresh();
    }

    /**
     * @throws AuthorizationException
     */
    public function rejectLeave(Leave $leave, User $approver): Leave
    {
        $allowed = $this->tenantContext->runFor(
            (int) $leave->school_id,
            fn (): bool => Gate::forUser($approver)->allows('reject', $leave),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only an Admin or HOD can reject leave requests.');
        }

        $leave->update([
            'status' => 'rejected',
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);

        return $leave->refresh();
    }

    /**
     * Calculate attendance percentage: (present + late * 0.5) / total * 100.
     * Returns 100.0 if the student has no attendance records for the term.
     */
    public function getAttendancePercentage(int $studentId, int $termId): float
    {
        $records = Attendance::query()
            ->withoutSchoolScope()
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->get(['status']);

        $total = $records->count();
        if ($total === 0) {
            return 100.0;
        }

        $present = $records->where('status', 'present')->count();
        $late = $records->where('status', 'late')->count();

        return round((($present + ($late * 0.5)) / $total) * 100, 2);
    }

    /**
     * @return array{
     *     records: Collection<int, Attendance>,
     *     total: int,
     *     present: int,
     *     absent: int,
     *     late: int,
     *     excused: int
     * }
     */
    public function getClassAttendance(int $classId, string $date): array
    {
        $normalizedDate = Carbon::parse($date)->toDateString();

        $records = Attendance::query()
            ->with(['student', 'marker'])
            ->where('class_id', $classId)
            ->whereDate('date', $normalizedDate)
            ->orderBy('student_id')
            ->get();

        return [
            'records' => $records,
            'total' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'late' => $records->where('status', 'late')->count(),
            'excused' => $records->where('status', 'excused')->count(),
        ];
    }

    /**
     * Return students in a term whose attendance percentage is strictly below threshold.
     *
     * @return SupportCollection<int, array{student: Student, percentage: float}>
     */
    public function getChronicAbsentees(int $termId, float $threshold = 70.0): SupportCollection
    {
        $studentIds = Attendance::query()
            ->where('term_id', $termId)
            ->distinct()
            ->pluck('student_id');

        $students = Student::query()
            ->whereIn('id', $studentIds)
            ->get();

        return $students
            ->map(function (Student $student) use ($termId): array {
                return [
                    'student' => $student,
                    'percentage' => $this->getAttendancePercentage($student->getKey(), $termId),
                ];
            })
            ->filter(fn (array $entry): bool => $entry['percentage'] < $threshold)
            ->values();
    }

    /**
     * @return Collection<int, Attendance>
     */
    public function getAbsenteesForDate(string $date, ?int $classId = null): Collection
    {
        $normalizedDate = Carbon::parse($date)->toDateString();

        return Attendance::query()
            ->with(['student', 'schoolClass'])
            ->whereDate('date', $normalizedDate)
            ->where('status', 'absent')
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->get();
    }

    /**
     * Generate base64-encoded JSON QR string for a student: {admission_no, school_id}.
     */
    public function generateQrForStudent(Student $student): string
    {
        $payload = json_encode([
            'admission_no' => $student->admission_no,
            'school_id' => $student->school_id,
        ], JSON_THROW_ON_ERROR);

        return base64_encode($payload);
    }

    /**
     * Render SVG QR code for the student's base64 QR payload using simple-qrcode.
     */
    public function generateQrSvgForStudent(Student $student): string
    {
        return (string) QrCode::format('svg')
            ->size(200)
            ->margin(1)
            ->generate($this->generateQrForStudent($student));
    }

    /**
     * Decode a scanned base64 QR payload and mark attendance for today (or given date).
     *
     * @throws ValidationException|AuthorizationException
     */
    public function scanQrAttendance(string $qr, string $status, User $teacher, ?string $date = null): Attendance
    {
        $decoded = base64_decode($qr, true);
        $data = is_string($decoded) ? json_decode($decoded, true) : null;

        if (! is_array($data) || empty($data['admission_no']) || empty($data['school_id'])) {
            throw ValidationException::withMessages([
                'qr' => ['Invalid QR code payload.'],
            ]);
        }

        $schoolId = (int) $data['school_id'];

        $isAuthorizedTeacher = $teacher->is_super_admin || (
            (int) $teacher->school_id === $schoolId
            && $this->tenantContext->runFor($schoolId, fn (): bool => $teacher->hasRole('teacher'))
        );

        if (! $isAuthorizedTeacher) {
            throw new AuthorizationException('Only a teacher in this school may scan student attendance.');
        }

        $student = Student::query()
            ->forSchool($schoolId)
            ->where('admission_no', $data['admission_no'])
            ->first();

        if ($student === null) {
            throw ValidationException::withMessages([
                'qr' => ['Student not found for this school.'],
            ]);
        }

        return $this->markSingle(
            studentId: $student->getKey(),
            date: $date ?? now()->toDateString(),
            status: $status,
            markedBy: $teacher->getKey(),
        );
    }

    /**
     * @throws ValidationException
     */
    protected function assertDateNotInFuture(string $date): string
    {
        $parsed = Carbon::parse($date)->startOfDay();

        if ($parsed->gt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'date' => ['Attendance date cannot be in the future.'],
            ]);
        }

        return $parsed->toDateString();
    }

    /**
     * @throws ValidationException
     */
    protected function resolveCurrentTerm(int $schoolId): Term
    {
        $term = Term::query()
            ->forSchool($schoolId)
            ->where('is_current', true)
            ->first()
            ?? Term::query()->forSchool($schoolId)->latest('id')->first();

        if ($term === null) {
            throw ValidationException::withMessages([
                'term_id' => ['No active term configured for this school.'],
            ]);
        }

        return $term;
    }
}
