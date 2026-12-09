<?php

namespace App\Modules\Admission\Database\Factories;

use App\Modules\Admission\Models\Application;
use App\Modules\Core\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $classes = ['Primary 1', 'Primary 4', 'Grade 5', 'JSS1', 'JSS2', 'SS1'];

        return [
            'school_id' => School::factory(),
            'reference_code' => 'APP-'.date('Y').'-'.strtoupper(Str::random(6)),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'middle_name' => fake()->optional()->firstName(),
            'gender' => fake()->randomElement(['male', 'female']),
            'dob' => fake()->dateTimeBetween('-16 years', '-6 years')->format('Y-m-d'),
            'class_applying_for' => fake()->randomElement($classes),
            'term' => fake()->randomElement(['First Term', 'Second Term', 'Third Term']),
            'guardian_name' => fake()->name(),
            'guardian_phone' => '080'.fake()->numerify('########'),
            'guardian_email' => fake()->unique()->safeEmail(),
            'guardian_relationship' => fake()->randomElement(['father', 'mother', 'guardian']),
            'previous_school' => fake()->optional()->company().' School',
            'address' => fake()->address(),
            'status' => 'pending',
            'entrance_score' => null,
            'interview_notes' => null,
            'rejection_reason' => null,
            'documents' => [],
            'applied_at' => now(),
            'processed_by' => null,
        ];
    }

    public function forSchool(School|int $school): static
    {
        return $this->state(fn (): array => [
            'school_id' => $school instanceof School ? $school->getKey() : $school,
        ]);
    }
}
