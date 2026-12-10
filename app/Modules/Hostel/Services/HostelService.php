<?php

namespace App\Modules\Hostel\Services;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Hostel\Models\Hostel;
use App\Modules\Hostel\Models\HostelAllocation;
use App\Modules\Hostel\Models\HostelRoom;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HostelService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createHostel(array $data): Hostel
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Hostel::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'name' => trim((string) $data['name']),
            'gender' => strtolower((string) $data['gender']),
            'capacity' => max(1, (int) ($data['capacity'] ?? 50)),
            'warden_id' => $data['warden_id'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoom(array $data): HostelRoom
    {
        /** @var Hostel $hostel */
        $hostel = Hostel::query()->withoutSchoolScope()->findOrFail((int) $data['hostel_id']);
        $schoolId = (int) ($data['school_id'] ?? $hostel->school_id);

        return HostelRoom::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'hostel_id' => $hostel->getKey(),
            'room_no' => trim((string) $data['room_no']),
            'capacity' => max(1, (int) ($data['capacity'] ?? 4)),
            'occupants_count' => (int) ($data['occupants_count'] ?? 0),
            'status' => $data['status'] ?? 'available',
        ]);
    }

    /**
     * Allocate a student to a hostel room with gender, capacity, and term uniqueness validation.
     *
     * @throws ValidationException
     */
    public function allocateRoom(int $studentId, int $roomId, int $termId, ?string $bedNo = null): HostelAllocation
    {
        /** @var HostelRoom $room */
        $room = HostelRoom::query()->withoutSchoolScope()->with('hostel')->findOrFail($roomId);
        $schoolId = (int) $room->school_id;

        /** @var Hostel $hostel */
        $hostel = $room->hostel;

        if ($hostel->status !== 'active') {
            throw ValidationException::withMessages([
                'hostel_room_id' => ['Selected hostel is currently inactive.'],
            ]);
        }

        if ($room->status === 'maintenance') {
            throw ValidationException::withMessages([
                'hostel_room_id' => ['Selected room is under maintenance.'],
            ]);
        }

        /** @var Student $student */
        $student = Student::query()->forSchool($schoolId)->findOrFail($studentId);
        Term::query()->forSchool($schoolId)->findOrFail($termId);

        if (strtolower((string) $student->gender) !== strtolower((string) $hostel->gender)) {
            throw ValidationException::withMessages([
                'student_id' => ["Student gender ({$student->gender}) does not match hostel gender ({$hostel->gender})."],
            ]);
        }

        $alreadyAllocated = HostelAllocation::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->where('term_id', $termId)
            ->exists();

        if ($alreadyAllocated) {
            throw ValidationException::withMessages([
                'student_id' => ['Student already has a hostel allocation for this term.'],
            ]);
        }

        return DB::transaction(function () use ($schoolId, $student, $room, $termId, $bedNo): HostelAllocation {
            $lockedRoom = HostelRoom::query()->forSchool($schoolId)->lockForUpdate()->findOrFail($room->getKey());

            if ($lockedRoom->occupants_count >= $lockedRoom->capacity) {
                throw ValidationException::withMessages([
                    'hostel_room_id' => ["Room {$lockedRoom->room_no} is already full ({$lockedRoom->occupants_count}/{$lockedRoom->capacity})."],
                ]);
            }

            $newCount = $lockedRoom->occupants_count + 1;
            $lockedRoom->update([
                'occupants_count' => $newCount,
                'status' => $newCount >= $lockedRoom->capacity ? 'full' : 'available',
            ]);

            return HostelAllocation::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'student_id' => $student->getKey(),
                'hostel_room_id' => $lockedRoom->getKey(),
                'term_id' => $termId,
                'bed_no' => $bedNo ?? 'Bed '.$newCount,
                'allocated_at' => now(),
                'status' => 'active',
            ]);
        });
    }

    /**
     * Vacate a student from a hostel room and decrement room occupancy.
     *
     * @throws ValidationException
     */
    public function vacateRoom(int $allocationId): HostelAllocation
    {
        /** @var HostelAllocation $allocation */
        $allocation = HostelAllocation::query()->withoutSchoolScope()->findOrFail($allocationId);
        $schoolId = (int) $allocation->school_id;

        if ($allocation->status === 'vacated') {
            throw ValidationException::withMessages([
                'allocation_id' => ['This allocation has already been vacated.'],
            ]);
        }

        return DB::transaction(function () use ($allocation, $schoolId): HostelAllocation {
            $allocation->update([
                'vacated_at' => now(),
                'status' => 'vacated',
            ]);

            $lockedRoom = HostelRoom::query()->forSchool($schoolId)->lockForUpdate()->find($allocation->hostel_room_id);
            if ($lockedRoom !== null) {
                $newCount = max(0, $lockedRoom->occupants_count - 1);
                $lockedRoom->update([
                    'occupants_count' => $newCount,
                    'status' => $lockedRoom->status === 'maintenance' ? 'maintenance' : 'available',
                ]);
            }

            return $allocation->refresh();
        });
    }

    /**
     * Return real-time available bed count across all non-maintenance rooms in a hostel.
     */
    public function getAvailableBeds(int $hostelId): int
    {
        $hostel = Hostel::query()->withoutSchoolScope()->findOrFail($hostelId);
        $rooms = HostelRoom::query()
            ->forSchool((int) $hostel->school_id)
            ->where('hostel_id', $hostelId)
            ->where('status', '!=', 'maintenance')
            ->get();

        return (int) $rooms->sum(fn (HostelRoom $r): int => max(0, $r->capacity - $r->occupants_count));
    }
}
