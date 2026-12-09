<?php

namespace App\Modules\Hostel\Database\Seeders;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Hostel\Models\Hostel;
use App\Modules\Hostel\Models\HostelAllocation;
use App\Modules\Hostel\Models\HostelRoom;
use App\Modules\Hostel\Services\HostelService;
use Illuminate\Database\Seeder;

class HostelSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $term = Term::query()->forSchool($school->id)->where('is_current', true)->first()
            ?? Term::query()->forSchool($school->id)->first();
        if ($term === null) {
            return;
        }

        $service = app(HostelService::class);

        $boys = Hostel::query()->forSchool($school->id)->where('name', 'Boys Hostel A')->first();
        if ($boys === null) {
            $boys = $service->createHostel([
                'school_id' => $school->id,
                'name' => 'Boys Hostel A',
                'gender' => 'male',
                'capacity' => 12,
                'status' => 'active',
            ]);
        }

        $girls = Hostel::query()->forSchool($school->id)->where('name', 'Girls Hostel A')->first();
        if ($girls === null) {
            $girls = $service->createHostel([
                'school_id' => $school->id,
                'name' => 'Girls Hostel A',
                'gender' => 'female',
                'capacity' => 12,
                'status' => 'active',
            ]);
        }

        $boysRooms = [];
        foreach (['A101', 'A102', 'A103'] as $roomNo) {
            $room = HostelRoom::query()->forSchool($school->id)->where('hostel_id', $boys->id)->where('room_no', $roomNo)->first();
            $boysRooms[] = $room ?? $service->createRoom([
                'school_id' => $school->id,
                'hostel_id' => $boys->id,
                'room_no' => $roomNo,
                'capacity' => 4,
            ]);
        }

        $girlsRooms = [];
        foreach (['B101', 'B102', 'B103'] as $roomNo) {
            $room = HostelRoom::query()->forSchool($school->id)->where('hostel_id', $girls->id)->where('room_no', $roomNo)->first();
            $girlsRooms[] = $room ?? $service->createRoom([
                'school_id' => $school->id,
                'hostel_id' => $girls->id,
                'room_no' => $roomNo,
                'capacity' => 4,
            ]);
        }

        if (HostelAllocation::query()->forSchool($school->id)->exists()) {
            return;
        }

        $maleStudents = Student::query()->forSchool($school->id)->where('status', 'active')->where('gender', 'male')->limit(2)->get();
        foreach ($maleStudents as $idx => $student) {
            $service->allocateRoom($student->id, $boysRooms[0]->id, $term->id, 'Bed '.($idx + 1));
        }

        $femaleStudents = Student::query()->forSchool($school->id)->where('status', 'active')->where('gender', 'female')->limit(2)->get();
        foreach ($femaleStudents as $idx => $student) {
            $service->allocateRoom($student->id, $girlsRooms[0]->id, $term->id, 'Bed '.($idx + 1));
        }
    }
}
