<?php

namespace App\Modules\Academics\Database\Factories;

use App\Modules\Academics\Models\Subject;
use App\Modules\Core\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->unique()->words(2, true),
            'code' => strtoupper(fake()->unique()->lexify('???')).fake()->numberBetween(101, 499),
            'department' => fake()->randomElement(['Science', 'Arts', 'Commercial', 'General']),
            'is_core' => true,
            'description' => fake()->sentence(),
        ];
    }

    public function forSchool(School|int $school): static
    {
        return $this->state(fn (): array => [
            'school_id' => $school instanceof School ? $school->getKey() : $school,
        ]);
    }
}
