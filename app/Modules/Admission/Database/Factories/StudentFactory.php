<?php

namespace App\Modules\Admission\Database\Factories;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $classes = ['Primary 1', 'Primary 4', 'Grade 5', 'JSS1', 'JSS2', 'SS1'];

        return [
            'school_id' => School::factory(),
            'user_id' => null,
            'parent_id' => null,
            'admission_no' => 'SCH-'.date('Y').'-'.fake()->unique()->numerify('#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'middle_name' => fake()->optional()->firstName(),
            'gender' => fake()->randomElement(['male', 'female']),
            'dob' => fake()->dateTimeBetween('-16 years', '-6 years')->format('Y-m-d'),
            'class_id' => fake()->randomElement($classes),
            'arm' => fake()->randomElement(['A', 'B', 'C']),
            'admission_date' => now()->toDateString(),
            'status' => 'active',
            'blood_group' => fake()->randomElement(['A+', 'A-', 'B+', 'O+', 'O-', 'AB+']),
            'genotype' => fake()->randomElement(['AA', 'AS', 'SS']),
            'allergies' => fake()->optional()->sentence(),
            'medical_notes' => null,
            'address' => fake()->address(),
            'photo_path' => null,
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => '080'.fake()->numerify('########'),
            'created_by' => null,
        ];
    }

    public function forSchool(School|int $school): static
    {
        return $this->state(fn (): array => [
            'school_id' => $school instanceof School ? $school->getKey() : $school,
        ]);
    }

    public function withParent(User $parent): static
    {
        return $this->state(fn (): array => [
            'parent_id' => $parent->getKey(),
            'school_id' => $parent->school_id ?? $this->school_id,
        ]);
    }
}
