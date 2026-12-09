<?php

namespace App\Modules\Timetable\Services;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Timetable\Models\TimetableSlot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    /** @var list<string> */
    public const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri'];

    /** @var list<string> */
    public const ALL_DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** @var list<array{start: string, end: string}> */
    public const DEFAULT_PERIODS = [
        ['start' => '08:00:00', 'end' => '09:00:00'],
        ['start' => '09:00:00', 'end' => '10:00:00'],
        ['start' => '10:00:00', 'end' => '11:00:00'],
        ['start' => '11:00:00', 'end' => '12:00:00'],
        ['start' => '12:00:00', 'end' => '13:00:00'],
        ['start' => '13:00:00', 'end' => '14:00:00'],
    ];

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Create a timetable slot with teacher, class, and room clash validation.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createSlot(array $data): TimetableSlot
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $payload = $this->validateAndPreparePayload($schoolId, $data);

        return TimetableSlot::query()->forSchool($schoolId)->create($payload);
    }

    /**
     * Update a timetable slot with clash validation.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateSlot(TimetableSlot $slot, array $data): TimetableSlot
    {
        $schoolId = (int) ($data['school_id'] ?? $slot->school_id);
        $merged = array_merge([
            'class_id' => $slot->class_id,
            'subject_id' => $slot->subject_id,
            'teacher_id' => $slot->teacher_id,
            'day_of_week' => $slot->day_of_week,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'room' => $slot->room,
        ], $data);

        $payload = $this->validateAndPreparePayload($schoolId, $merged, (int) $slot->getKey());

        $slot->update($payload);

        return $slot->refresh();
    }

    /**
     * Return timetable slots for a class grouped by day Mon-Fri (plus Sat if present), ordered by start_time.
     *
     * @return array<string, Collection<int, TimetableSlot>>
     */
    public function getTimetableForClass(int $classId, ?int $schoolId = null): array
    {
        $class = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $resolvedSchoolId = $schoolId ?? (int) $class->school_id;

        $slots = TimetableSlot::query()
            ->forSchool($resolvedSchoolId)
            ->with(['subject', 'teacher', 'schoolClass'])
            ->where('class_id', $classId)
            ->orderBy('start_time')
            ->get();

        return $this->groupByWeekday($slots);
    }

    /**
     * Return timetable slots for a teacher grouped by day Mon-Fri, ordered by start_time.
     *
     * @return array<string, Collection<int, TimetableSlot>>
     */
    public function getTimetableForTeacher(int $teacherId, ?int $schoolId = null): array
    {
        $teacher = User::query()->withoutSchoolScope()->findOrFail($teacherId);
        $resolvedSchoolId = $schoolId ?? (int) $teacher->school_id;

        $slots = TimetableSlot::query()
            ->forSchool($resolvedSchoolId)
            ->with(['subject', 'teacher', 'schoolClass'])
            ->where('teacher_id', $teacherId)
            ->orderBy('start_time')
            ->get();

        return $this->groupByWeekday($slots);
    }

    /**
     * Auto-generate a clash-free weekly timetable for a class (2 slots per week per assigned subject).
     */
    public function autoGenerateTimetable(int $classId, ?int $schoolId = null): int
    {
        /** @var SchoolClass $class */
        $class = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $resolvedSchoolId = $schoolId ?? (int) $class->school_id;

        $classSubjects = ClassSubject::query()
            ->forSchool($resolvedSchoolId)
            ->where('class_id', $classId)
            ->whereNotNull('teacher_id')
            ->orderBy('id')
            ->get();

        if ($classSubjects->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($resolvedSchoolId, $class, $classSubjects): int {
            $created = 0;

            foreach ($classSubjects as $cs) {
                $existingCount = TimetableSlot::query()
                    ->forSchool($resolvedSchoolId)
                    ->where('class_id', $class->getKey())
                    ->where('subject_id', $cs->subject_id)
                    ->count();

                $needed = max(0, 2 - $existingCount);

                if ($needed === 0) {
                    continue;
                }

                $assignedDays = TimetableSlot::query()
                    ->forSchool($resolvedSchoolId)
                    ->where('class_id', $class->getKey())
                    ->where('subject_id', $cs->subject_id)
                    ->pluck('day_of_week')
                    ->all();

                foreach (self::WEEKDAYS as $day) {
                    if ($needed <= 0) {
                        break;
                    }

                    // Spread subjects across distinct days where possible
                    if (in_array($day, $assignedDays, true)) {
                        continue;
                    }

                    foreach (self::DEFAULT_PERIODS as $period) {
                        if ($this->hasAnyClash(
                            schoolId: $resolvedSchoolId,
                            classId: (int) $class->getKey(),
                            teacherId: (int) $cs->teacher_id,
                            dayOfWeek: $day,
                            startTime: $period['start'],
                            endTime: $period['end'],
                            room: $class->room,
                        )) {
                            continue;
                        }

                        TimetableSlot::query()->forSchool($resolvedSchoolId)->create([
                            'school_id' => $resolvedSchoolId,
                            'class_id' => $class->getKey(),
                            'subject_id' => $cs->subject_id,
                            'teacher_id' => $cs->teacher_id,
                            'day_of_week' => $day,
                            'start_time' => $period['start'],
                            'end_time' => $period['end'],
                            'room' => $class->room,
                        ]);

                        $assignedDays[] = $day;
                        $created++;
                        $needed--;
                        break;
                    }
                }
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function validateAndPreparePayload(int $schoolId, array $data, ?int $ignoreSlotId = null): array
    {
        $day = strtolower(trim((string) ($data['day_of_week'] ?? '')));
        if (! in_array($day, self::ALL_DAYS, true)) {
            throw ValidationException::withMessages([
                'day_of_week' => ['Day of week must be one of: mon, tue, wed, thu, fri, sat.'],
            ]);
        }

        $startTime = $this->normalizeTime((string) ($data['start_time'] ?? ''));
        $endTime = $this->normalizeTime((string) ($data['end_time'] ?? ''));

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'end_time' => ['End time must be after start time.'],
            ]);
        }

        $classId = (int) $data['class_id'];
        $subjectId = (int) $data['subject_id'];
        $teacherId = (int) $data['teacher_id'];
        $room = isset($data['room']) && trim((string) $data['room']) !== ''
            ? trim((string) $data['room'])
            : null;

        // Verify referenced records belong to this school
        SchoolClass::query()->forSchool($schoolId)->findOrFail($classId);
        Subject::query()->forSchool($schoolId)->findOrFail($subjectId);
        User::query()->forSchool($schoolId)->findOrFail($teacherId);

        // 1. Class clash check (overlapping interval or identical start_time)
        $classClash = TimetableSlot::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('day_of_week', $day)
            ->when($ignoreSlotId !== null, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where(function ($q) use ($startTime, $endTime): void {
                $q->where('start_time', $startTime)
                    ->orWhere(function ($overlap) use ($startTime, $endTime): void {
                        $overlap->where('start_time', '<', $endTime)
                            ->where('end_time', '>', $startTime);
                    });
            })
            ->exists();

        if ($classClash) {
            throw ValidationException::withMessages([
                'class_id' => ['Class is already booked for another subject during this time slot.'],
            ]);
        }

        // 2. Teacher clash check
        $teacherClash = TimetableSlot::query()
            ->forSchool($schoolId)
            ->where('teacher_id', $teacherId)
            ->where('day_of_week', $day)
            ->when($ignoreSlotId !== null, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where(function ($q) use ($startTime, $endTime): void {
                $q->where('start_time', $startTime)
                    ->orWhere(function ($overlap) use ($startTime, $endTime): void {
                        $overlap->where('start_time', '<', $endTime)
                            ->where('end_time', '>', $startTime);
                    });
            })
            ->exists();

        if ($teacherClash) {
            throw ValidationException::withMessages([
                'teacher_id' => ['Teacher is already double-booked during this time slot.'],
            ]);
        }

        // 3. Room clash check (if room specified)
        if ($room !== null) {
            $roomClash = TimetableSlot::query()
                ->forSchool($schoolId)
                ->where('room', $room)
                ->where('day_of_week', $day)
                ->when($ignoreSlotId !== null, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
                ->where(function ($q) use ($startTime, $endTime): void {
                    $q->where('start_time', $startTime)
                        ->orWhere(function ($overlap) use ($startTime, $endTime): void {
                            $overlap->where('start_time', '<', $endTime)
                                ->where('end_time', '>', $startTime);
                        });
                })
                ->exists();

            if ($roomClash) {
                throw ValidationException::withMessages([
                    'room' => ["Room {$room} is already booked during this time slot."],
                ]);
            }
        }

        return [
            'school_id' => $schoolId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'day_of_week' => $day,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room' => $room,
        ];
    }

    protected function hasAnyClash(
        int $schoolId,
        int $classId,
        int $teacherId,
        string $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $room,
    ): bool {
        $base = TimetableSlot::query()
            ->forSchool($schoolId)
            ->where('day_of_week', $dayOfWeek)
            ->where(function ($q) use ($startTime, $endTime): void {
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            });

        if ((clone $base)->where('class_id', $classId)->exists()) {
            return true;
        }

        if ((clone $base)->where('teacher_id', $teacherId)->exists()) {
            return true;
        }

        if ($room !== null && trim($room) !== '' && (clone $base)->where('room', trim($room))->exists()) {
            return true;
        }

        return false;
    }

    /**
     * @param  Collection<int, TimetableSlot>  $slots
     * @return array<string, Collection<int, TimetableSlot>>
     */
    protected function groupByWeekday(Collection $slots): array
    {
        $grouped = [];

        foreach (self::WEEKDAYS as $day) {
            $grouped[$day] = $slots
                ->where('day_of_week', $day)
                ->sortBy('start_time')
                ->values();
        }

        return $grouped;
    }

    protected function normalizeTime(string $time): string
    {
        $time = trim($time);
        if (strlen($time) === 5) {
            return $time.':00';
        }

        return $time;
    }
}
