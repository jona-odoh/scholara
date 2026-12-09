<?php

namespace App\Modules\Admission\Database\Seeders;

use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdmissionSeeder extends Seeder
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

            $admin = User::query()
                ->forSchool($school)
                ->where('email', 'admin@scholara.test')
                ->first();

            // Create 10 demo parents and 20 demo students (2 per parent)
            if (Student::query()->forSchool($school)->count() < 20) {
                $parents = [];

                for ($p = 1; $p <= 10; $p++) {
                    $parent = User::query()->withoutSchoolScope()->firstOrCreate(
                        ['email' => "parent{$p}@scholara.test"],
                        [
                            'school_id' => $school->getKey(),
                            'name' => "Parent {$p} Guardian",
                            'phone' => '0803'.str_pad((string) $p, 7, '0', STR_PAD_LEFT),
                            'password' => Hash::make('password'),
                            'is_active' => true,
                            'is_super_admin' => false,
                            'email_verified_at' => now(),
                        ],
                    );

                    if (! $parent->hasRole('parent')) {
                        $parent->assignRole('parent');
                    }

                    $parents[] = $parent;
                }

                $classes = ['Primary 1', 'Primary 4', 'Grade 5', 'JSS1', 'JSS2', 'SS1'];

                for ($i = 1; $i <= 20; $i++) {
                    $parent = $parents[($i - 1) % count($parents)];
                    $admissionNo = sprintf('SCH-%s-%05d', date('Y'), $i);

                    $student = Student::query()->forSchool($school)->firstOrCreate(
                        [
                            'school_id' => $school->getKey(),
                            'admission_no' => $admissionNo,
                        ],
                        [
                            'parent_id' => $parent->getKey(),
                            'first_name' => fake()->firstName(),
                            'last_name' => fake()->lastName(),
                            'gender' => $i % 2 === 0 ? 'female' : 'male',
                            'dob' => now()->subYears(8 + ($i % 8))->toDateString(),
                            'class_id' => $classes[($i - 1) % count($classes)],
                            'arm' => $i % 2 === 0 ? 'A' : 'B',
                            'admission_date' => now()->subDays(30 - $i)->toDateString(),
                            'status' => 'active',
                            'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$i % 4],
                            'genotype' => ['AA', 'AS'][$i % 2],
                            'address' => fake()->address(),
                            'emergency_contact_name' => $parent->name,
                            'emergency_contact_phone' => $parent->phone,
                            'created_by' => $admin?->getKey(),
                        ],
                    );

                    ParentChild::query()->forSchool($school)->firstOrCreate(
                        [
                            'parent_id' => $parent->getKey(),
                            'student_id' => $student->getKey(),
                        ],
                        [
                            'school_id' => $school->getKey(),
                            'relationship' => 'guardian',
                            'is_primary' => true,
                        ],
                    );
                }
            }

            // Create 5 demo applications across various statuses
            if (Application::query()->forSchool($school)->count() < 5) {
                $statuses = ['pending', 'pending', 'invited_for_test', 'offered', 'rejected'];

                foreach ($statuses as $idx => $status) {
                    $num = $idx + 1;
                    Application::query()->forSchool($school)->firstOrCreate(
                        [
                            'school_id' => $school->getKey(),
                            'reference_code' => sprintf('APP-%s-DEMO%02d', date('Y'), $num),
                        ],
                        [
                            'first_name' => fake()->firstName(),
                            'last_name' => fake()->lastName(),
                            'gender' => $num % 2 === 0 ? 'female' : 'male',
                            'dob' => now()->subYears(10 + $idx)->toDateString(),
                            'class_applying_for' => ['JSS1', 'Grade 5', 'JSS2', 'SS1', 'Primary 4'][$idx],
                            'term' => 'First Term',
                            'guardian_name' => fake()->name(),
                            'guardian_phone' => '0809'.str_pad((string) $num, 7, '1', STR_PAD_LEFT),
                            'guardian_email' => "applicant.guardian{$num}@scholara.test",
                            'guardian_relationship' => ['father', 'mother', 'guardian', 'father', 'mother'][$idx],
                            'previous_school' => fake()->company().' Preparatory',
                            'address' => fake()->address(),
                            'status' => $status,
                            'entrance_score' => $status === 'offered' ? 84.50 : null,
                            'interview_notes' => $status === 'offered' ? 'Strong performance in entrance exam.' : null,
                            'rejection_reason' => $status === 'rejected' ? 'Class capacity full for selected term.' : null,
                            'applied_at' => now()->subDays(5 - $idx),
                            'processed_by' => $status !== 'pending' ? $admin?->getKey() : null,
                        ],
                    );
                }
            }
        });
    }
}
