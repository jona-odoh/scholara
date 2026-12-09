<?php

namespace App\Modules\Timetable\Database\Seeders;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Timetable\Models\TimetableSlot;
use App\Modules\Timetable\Services\TimetableService;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $jss1a = SchoolClass::query()
            ->forSchool($school->id)
            ->where('name', 'JSS1')
            ->where('arm', 'A')
            ->first() ?? SchoolClass::query()->forSchool($school->id)->first();

        if ($jss1a === null) {
            return;
        }

        $assignments = ClassSubject::query()
            ->forSchool($school->id)
            ->where('class_id', $jss1a->id)
            ->whereNotNull('teacher_id')
            ->orderBy('id')
            ->get();

        if ($assignments->isEmpty()) {
            $fallbackTeacher = User::query()->forSchool($school->id)->first();
            if ($fallbackTeacher === null) {
                return;
            }
        }

        $service = app(TimetableService::class);
        $days = TimetableService::WEEKDAYS;
        $periods = TimetableService::DEFAULT_PERIODS; // 08:00 - 14:00 (6 periods/day)

        $index = 0;
        foreach ($days as $day) {
            foreach ($periods as $period) {
                $exists = TimetableSlot::query()
                    ->forSchool($school->id)
                    ->where('class_id', $jss1a->id)
                    ->where('day_of_week', $day)
                    ->where('start_time', $period['start'])
                    ->exists();

                if ($exists || $assignments->isEmpty()) {
                    $index++;

                    continue;
                }

                $cs = $assignments[$index % $assignments->count()];
                $index++;

                $service->createSlot([
                    'school_id' => $school->id,
                    'class_id' => $jss1a->id,
                    'subject_id' => $cs->subject_id,
                    'teacher_id' => $cs->teacher_id,
                    'day_of_week' => $day,
                    'start_time' => $period['start'],
                    'end_time' => $period['end'],
                    'room' => $jss1a->room ?? 'Room 101',
                ]);
            }
        }
    }
}
