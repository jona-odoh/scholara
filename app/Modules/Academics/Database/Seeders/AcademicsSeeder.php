<?php

namespace App\Modules\Academics\Database\Seeders;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Academics\Models\Timetable;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AcademicsSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        $academicsService = app(AcademicsService::class);

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school, $academicsService): void {
            foreach (['teacher', 'hod'] as $roleName) {
                Role::query()->firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'school_id' => $school->getKey(),
                ]);
            }

            $academicYear = AcademicYear::query()
                ->forSchool($school)
                ->where('is_current', true)
                ->first()
                ?? AcademicYear::query()->forSchool($school)->first();

            if ($academicYear === null) {
                $academicYear = AcademicYear::query()->forSchool($school)->create([
                    'school_id' => $school->getKey(),
                    'name' => '2026-2027',
                    'start_date' => '2026-09-01',
                    'end_date' => '2027-06-30',
                    'is_current' => true,
                    'is_active' => true,
                ]);
            }

            // 1. Create 2 terms (First Term current, Second Term)
            $firstTerm = Term::query()->forSchool($school)->firstOrCreate(
                [
                    'school_id' => $school->getKey(),
                    'academic_year_id' => $academicYear->getKey(),
                    'name' => 'First Term',
                ],
                [
                    'starts_at' => '2026-09-07',
                    'ends_at' => '2026-12-18',
                    'is_current' => true,
                ],
            );

            Term::query()->forSchool($school)->firstOrCreate(
                [
                    'school_id' => $school->getKey(),
                    'academic_year_id' => $academicYear->getKey(),
                    'name' => 'Second Term',
                ],
                [
                    'starts_at' => '2027-01-11',
                    'ends_at' => '2027-04-09',
                    'is_current' => false,
                ],
            );

            // 2. Seed 6 demo teachers
            $teachers = [];
            $teacherNames = [
                'Mr. Adebayo Ogunleye',
                'Mrs. Ngozi Nwosu',
                'Mr. Musa Ibrahim',
                'Mrs. Folake Adeyemi',
                'Mr. Emeka Okafor',
                'Mrs. Zainab Bello',
            ];

            foreach ($teacherNames as $idx => $teacherName) {
                $num = $idx + 1;
                $teacher = User::query()->withoutSchoolScope()->firstOrCreate(
                    ['email' => "teacher{$num}@scholara.test"],
                    [
                        'school_id' => $school->getKey(),
                        'name' => $teacherName,
                        'phone' => '0805'.str_pad((string) $num, 7, '0', STR_PAD_LEFT),
                        'password' => Hash::make('password'),
                        'is_active' => true,
                        'is_super_admin' => false,
                        'email_verified_at' => now(),
                    ],
                );

                if (! $teacher->hasRole('teacher')) {
                    $teacher->assignRole('teacher');
                }
                if ($idx === 0 && ! $teacher->hasRole('hod')) {
                    $teacher->assignRole('hod');
                }

                $teachers[] = $teacher;
            }

            // 3. Create 6 classes (JSS1 A, JSS1 B, JSS2 A, SS1 A, Grade 5 A, Grade 6 A)
            $classSpecs = [
                ['name' => 'JSS1', 'arm' => 'A', 'room' => 'Block A - 101'],
                ['name' => 'JSS1', 'arm' => 'B', 'room' => 'Block A - 102'],
                ['name' => 'JSS2', 'arm' => 'A', 'room' => 'Block A - 201'],
                ['name' => 'SS1', 'arm' => 'A', 'room' => 'Block B - 101'],
                ['name' => 'Grade 5', 'arm' => 'A', 'room' => 'Primary Wing - 5A'],
                ['name' => 'Grade 6', 'arm' => 'A', 'room' => 'Primary Wing - 6A'],
            ];

            $classes = [];
            foreach ($classSpecs as $idx => $spec) {
                $classes["{$spec['name']} {$spec['arm']}"] = SchoolClass::query()->forSchool($school)->firstOrCreate(
                    [
                        'school_id' => $school->getKey(),
                        'name' => $spec['name'],
                        'arm' => $spec['arm'],
                    ],
                    [
                        'academic_year_id' => $academicYear->getKey(),
                        'capacity' => 30,
                        'class_teacher_id' => $teachers[$idx % count($teachers)]->getKey(),
                        'room' => $spec['room'],
                        'status' => 'active',
                    ],
                );
            }

            // 4. Create 8 subjects
            $subjectSpecs = [
                ['name' => 'Mathematics', 'code' => 'MTH101', 'department' => 'Science', 'is_core' => true],
                ['name' => 'English', 'code' => 'ENG101', 'department' => 'Arts', 'is_core' => true],
                ['name' => 'Physics', 'code' => 'PHY101', 'department' => 'Science', 'is_core' => false],
                ['name' => 'Chemistry', 'code' => 'CHM101', 'department' => 'Science', 'is_core' => false],
                ['name' => 'Biology', 'code' => 'BIO101', 'department' => 'Science', 'is_core' => false],
                ['name' => 'Economics', 'code' => 'ECO101', 'department' => 'Commercial', 'is_core' => false],
                ['name' => 'CRS', 'code' => 'CRS101', 'department' => 'Arts', 'is_core' => false],
                ['name' => 'Computer', 'code' => 'CMP101', 'department' => 'General', 'is_core' => true],
            ];

            $subjects = [];
            foreach ($subjectSpecs as $spec) {
                $subjects[$spec['code']] = Subject::query()->forSchool($school)->firstOrCreate(
                    [
                        'school_id' => $school->getKey(),
                        'code' => $spec['code'],
                    ],
                    [
                        'name' => $spec['name'],
                        'department' => $spec['department'],
                        'is_core' => $spec['is_core'],
                        'description' => "{$spec['name']} curriculum for {$spec['department']} department.",
                    ],
                );
            }

            // 5. Assign teachers to subjects for JSS1 A
            $jss1A = $classes['JSS1 A'];
            $subjectList = array_values($subjects);

            foreach ($subjectList as $idx => $subject) {
                ClassSubject::query()->forSchool($school)->firstOrCreate(
                    [
                        'class_id' => $jss1A->getKey(),
                        'subject_id' => $subject->getKey(),
                    ],
                    [
                        'school_id' => $school->getKey(),
                        'teacher_id' => $teachers[$idx % count($teachers)]->getKey(),
                    ],
                );
            }

            // 6. Create sample timetable for JSS1 A (Mon-Fri, 2 periods/day)
            if (Timetable::query()->forSchool($school)->where('class_id', $jss1A->getKey())->count() === 0) {
                $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
                $periodTimes = [
                    1 => ['08:00', '08:45'],
                    2 => ['08:50', '09:35'],
                ];

                foreach ($days as $dayIdx => $day) {
                    foreach ([1, 2] as $period) {
                        $subjectIndex = ($dayIdx * 2 + ($period - 1)) % count($subjectList);
                        $subject = $subjectList[$subjectIndex];
                        $teacher = $teachers[$subjectIndex % count($teachers)];

                        $academicsService->createTimetableSlot([
                            'school_id' => $school->getKey(),
                            'class_id' => $jss1A->getKey(),
                            'subject_id' => $subject->getKey(),
                            'teacher_id' => $teacher->getKey(),
                            'day_of_week' => $day,
                            'period' => $period,
                            'starts_at' => $periodTimes[$period][0],
                            'ends_at' => $periodTimes[$period][1],
                            'room' => $jss1A->room,
                            'term_id' => $firstTerm->getKey(),
                        ]);
                    }
                }
            }

            // 7. Create 5 sample lesson plans
            if (LessonPlan::query()->forSchool($school)->count() < 5) {
                $plans = [
                    ['week' => 1, 'subject' => 'MTH101', 'topic' => 'Whole Numbers & Place Value', 'status' => 'approved'],
                    ['week' => 2, 'subject' => 'MTH101', 'topic' => 'Fractions and Decimals', 'status' => 'approved'],
                    ['week' => 3, 'subject' => 'ENG101', 'topic' => 'Parts of Speech Overview', 'status' => 'submitted'],
                    ['week' => 4, 'subject' => 'CMP101', 'topic' => 'Introduction to Computer Systems', 'status' => 'approved'],
                    ['week' => 5, 'subject' => 'BIO101', 'topic' => 'Characteristics of Living Things', 'status' => 'draft'],
                ];

                foreach ($plans as $idx => $plan) {
                    LessonPlan::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'teacher_id' => $teachers[$idx % count($teachers)]->getKey(),
                        'class_id' => $jss1A->getKey(),
                        'subject_id' => $subjects[$plan['subject']]->getKey(),
                        'term_id' => $firstTerm->getKey(),
                        'week' => $plan['week'],
                        'topic' => $plan['topic'],
                        'objectives' => "Students will understand and apply {$plan['topic']}.",
                        'materials' => 'Textbook, whiteboard, and class worksheets.',
                        'status' => $plan['status'],
                    ]);
                }
            }
        });
    }
}
