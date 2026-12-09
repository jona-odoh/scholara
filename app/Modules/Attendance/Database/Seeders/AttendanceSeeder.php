<?php

namespace App\Modules\Attendance\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Models\Leave;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school): void {
            $term = Term::query()->forSchool($school)->where('is_current', true)->first();
            $jss1A = SchoolClass::query()
                ->forSchool($school)
                ->where('name', 'JSS1')
                ->where('arm', 'A')
                ->first();

            $admin = User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();
            $teachers = User::query()
                ->forSchool($school)
                ->where('email', 'like', 'teacher%@scholara.test')
                ->orderBy('id')
                ->get();

            if ($term !== null && $jss1A !== null) {
                $students = Student::query()
                    ->forSchool($school)
                    ->where('class_id', $jss1A->getKey())
                    ->orderBy('id')
                    ->get();

                // Last 5 school days (Mon-Fri)
                $schoolDays = [];
                $cursor = Carbon::today();
                while (count($schoolDays) < 5) {
                    if ($cursor->isWeekday()) {
                        $schoolDays[] = $cursor->toDateString();
                    }
                    $cursor->subDay();
                }

                $slotIndex = 0;
                foreach ($schoolDays as $date) {
                    foreach ($students as $student) {
                        $slotIndex++;
                        // 90% present, 5% absent, 5% late (every 20th absent, every 20th-1 late)
                        $mod = $slotIndex % 20;
                        $status = match (true) {
                            $mod === 0 => 'absent',
                            $mod === 19 => 'late',
                            default => 'present',
                        };

                        Attendance::query()->forSchool($school)->firstOrCreate(
                            [
                                'school_id' => $school->getKey(),
                                'student_id' => $student->getKey(),
                                'date' => $date,
                            ],
                            [
                                'class_id' => $jss1A->getKey(),
                                'term_id' => $term->getKey(),
                                'status' => $status,
                                'marked_by' => $teachers->first()?->getKey() ?? $admin?->getKey(),
                            ],
                        );
                    }
                }
            }

            // Create 3 demo leaves: 1 approved, 1 pending, 1 rejected
            if (Leave::query()->forSchool($school)->count() < 3 && $teachers->count() >= 3) {
                $leaveSpecs = [
                    [
                        'user' => $teachers[0],
                        'type' => 'annual',
                        'start_date' => now()->addDays(5)->toDateString(),
                        'end_date' => now()->addDays(7)->toDateString(),
                        'reason' => 'Scheduled family travel.',
                        'status' => 'approved',
                        'approved_by' => $admin?->getKey(),
                        'approved_at' => now(),
                    ],
                    [
                        'user' => $teachers[1],
                        'type' => 'casual',
                        'start_date' => now()->addDays(10)->toDateString(),
                        'end_date' => now()->addDays(11)->toDateString(),
                        'reason' => 'Personal appointment.',
                        'status' => 'pending',
                        'approved_by' => null,
                        'approved_at' => null,
                    ],
                    [
                        'user' => $teachers[2],
                        'type' => 'emergency',
                        'start_date' => now()->addDays(14)->toDateString(),
                        'end_date' => now()->addDays(15)->toDateString(),
                        'reason' => 'Overlaps with exam invigilation schedule.',
                        'status' => 'rejected',
                        'approved_by' => $admin?->getKey(),
                        'approved_at' => now(),
                    ],
                ];

                foreach ($leaveSpecs as $spec) {
                    Leave::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'user_id' => $spec['user']->getKey(),
                        'type' => $spec['type'],
                        'start_date' => $spec['start_date'],
                        'end_date' => $spec['end_date'],
                        'reason' => $spec['reason'],
                        'status' => $spec['status'],
                        'approved_by' => $spec['approved_by'],
                        'approved_at' => $spec['approved_at'],
                    ]);
                }
            }
        });
    }
}
