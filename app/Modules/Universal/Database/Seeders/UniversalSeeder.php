<?php

namespace App\Modules\Universal\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Services\IslamicService;
use App\Modules\Universal\Services\MontessoriService;
use App\Modules\Universal\Services\SpecialNeedsService;
use App\Modules\Universal\Services\UniversityService;
use App\Modules\Universal\Services\VocationalService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UniversalSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('teacher', 'web');
        Role::findOrCreate('admin', 'web');

        $configs = [
            ['slug' => 'lagos-university-demo', 'code' => 'UNI-LAG', 'name' => 'Lagos University Demo', 'type' => 'university'],
            ['slug' => 'skills-academy-demo', 'code' => 'VOC-SKL', 'name' => 'Skills Academy', 'type' => 'vocational'],
            ['slug' => 'noor-islamic-school', 'code' => 'ISL-NOR', 'name' => 'Noor Islamic School', 'type' => 'islamic'],
            ['slug' => 'little-explorers-montessori', 'code' => 'MNT-EXP', 'name' => 'Little Explorers Montessori', 'type' => 'montessori'],
            ['slug' => 'hope-special-school', 'code' => 'SPN-HOP', 'name' => 'Hope Special School', 'type' => 'special_needs'],
            ['slug' => 'grace-mixed-school', 'code' => 'MIX-GRC', 'name' => 'Grace Mixed School', 'type' => 'mixed'],
        ];

        $tenantContext = app(TenantContext::class);

        foreach ($configs as $cfg) {
            if (School::query()->where('slug', $cfg['slug'])->exists()) {
                continue;
            }

            $school = School::query()->create([
                'name' => $cfg['name'],
                'slug' => $cfg['slug'],
                'code' => $cfg['code'],
                'school_type' => $cfg['type'],
                'email' => $cfg['slug'].'@scholara.test',
                'timezone' => 'Africa/Lagos',
                'currency' => 'NGN',
                'is_active' => true,
            ]);

            $tenantContext->setSchoolId($school->id);

            $year = AcademicYear::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'name' => '2026/2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-07-31',
                'is_current' => true,
                'is_active' => true,
            ]);

            // 2 teachers per school
            $teachers = [];
            for ($t = 1; $t <= 2; $t++) {
                $teacher = User::query()->create([
                    'school_id' => $school->id,
                    'name' => "{$cfg['name']} Staff {$t}",
                    'email' => "staff{$t}.{$cfg['slug']}@scholara.test",
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
                $tenantContext->runFor($school->id, fn () => $teacher->assignRole('teacher'));
                $teachers[] = $teacher;
            }

            // 3 students per school
            $students = [];
            for ($s = 1; $s <= 3; $s++) {
                $students[] = Student::factory()->forSchool($school)->create([
                    'created_by' => $teachers[0]->id,
                    'status' => 'active',
                ]);
            }

            // Type-specific sample data
            if ($cfg['type'] === 'university') {
                $uni = app(UniversityService::class);
                $course = $uni->createCourse([
                    'school_id' => $school->id,
                    'code' => 'CSC101',
                    'title' => 'Introduction to Computer Science',
                    'credit_units' => 3,
                    'semester' => 'first',
                    'level' => 100,
                    'department' => 'Computer Science',
                    'lecturer_id' => $teachers[0]->id,
                ]);
                $uni->enrollStudent($students[0]->id, $course->id, 'first', $year->id, 34, 48);
            } elseif ($cfg['type'] === 'vocational') {
                $voc = app(VocationalService::class);
                $mod = $voc->createModule([
                    'school_id' => $school->id,
                    'title' => 'Arc Welding & Metal Fabrication',
                    'trade' => 'Welding',
                    'duration_weeks' => 12,
                    'level' => 'beginner',
                ]);
                $voc->assessSkill($mod->id, $students[0]->id, 30, 45, $teachers[0]->id);
            } elseif ($cfg['type'] === 'islamic') {
                app(IslamicService::class)->recordQuranProgress([
                    'school_id' => $school->id,
                    'student_id' => $students[0]->id,
                    'surah_no' => 1,
                    'ayah_from' => 1,
                    'ayah_to' => 7,
                    'status' => 'memorized',
                    'teacher_id' => $teachers[0]->id,
                ]);
            } elseif ($cfg['type'] === 'montessori') {
                app(MontessoriService::class)->recordObservation([
                    'school_id' => $school->id,
                    'student_id' => $students[0]->id,
                    'area' => 'practical_life',
                    'activity' => 'Pouring Water',
                    'level' => 'mastered',
                    'notes' => 'Completed independently with steady control.',
                    'guide_id' => $teachers[0]->id,
                ]);
            } elseif ($cfg['type'] === 'special_needs') {
                $sp = app(SpecialNeedsService::class);
                $plan = $sp->createIEP([
                    'school_id' => $school->id,
                    'student_id' => $students[0]->id,
                    'disability_type' => 'Dyslexia',
                    'support_needs' => 'Phonics reading support and extended exam time.',
                    'therapist_name' => 'Dr. Amina Bello',
                    'accommodations' => ['Extra Time', 'Large Print'],
                    'created_by' => $teachers[0]->id,
                ]);
                $sp->addGoal($plan->id, [
                    'goal_title' => 'Read 20 sight words fluently',
                    'target_percentage' => 100,
                    'current_percentage' => 65,
                ]);
            } elseif ($cfg['type'] === 'mixed') {
                foreach ([
                    ['Nursery 1', 'nursery'],
                    ['Primary 4', 'primary'],
                    ['JSS1', 'secondary'],
                ] as [$className, $classType]) {
                    SchoolClass::query()->forSchool($school->id)->firstOrCreate([
                        'school_id' => $school->id,
                        'name' => $className,
                        'arm' => 'A',
                    ], [
                        'academic_year_id' => $year->id,
                        'class_type' => $classType,
                        'capacity' => 25,
                        'status' => 'active',
                    ]);
                }
            }
        }

        $tenantContext->setSchoolId(null);
    }
}
