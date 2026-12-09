<?php

namespace App\Modules\Portal\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class PortalSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school): void {
            Role::query()->firstOrCreate([
                'name' => 'parent',
                'guard_name' => 'web',
                'school_id' => $school->getKey(),
            ]);

            Role::query()->firstOrCreate([
                'name' => 'student',
                'guard_name' => 'web',
                'school_id' => $school->getKey(),
            ]);

            // Ensure demo parent from AdmissionSeeder has known credentials: parent1@scholara.test / password
            $demoParent = User::query()
                ->withoutSchoolScope()
                ->where('email', 'parent1@scholara.test')
                ->first();

            if ($demoParent !== null) {
                $demoParent->update([
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
                if (! $demoParent->hasRole('parent')) {
                    $demoParent->assignRole('parent');
                }
            }

            // Ensure a demo student in JSS1 A has a student login: student1@scholara.test / password
            $jss1A = SchoolClass::query()
                ->forSchool($school)
                ->where('name', 'JSS1')
                ->where('arm', 'A')
                ->first();

            $targetStudent = Student::query()
                ->forSchool($school)
                ->when($jss1A !== null, fn ($q) => $q->where('class_id', $jss1A->getKey()))
                ->orderBy('id')
                ->first()
                ?? Student::query()->forSchool($school)->orderBy('id')->first();

            if ($targetStudent !== null) {
                $studentUser = User::query()->withoutSchoolScope()->firstOrCreate(
                    ['email' => 'student1@scholara.test'],
                    [
                        'school_id' => $school->getKey(),
                        'name' => $targetStudent->full_name,
                        'password' => Hash::make('password'),
                        'is_active' => true,
                        'is_super_admin' => false,
                        'email_verified_at' => now(),
                    ],
                );

                if (! $studentUser->hasRole('student')) {
                    $studentUser->assignRole('student');
                }

                if ($targetStudent->user_id !== $studentUser->getKey()) {
                    $targetStudent->update(['user_id' => $studentUser->getKey()]);
                }
            }
        });
    }
}
