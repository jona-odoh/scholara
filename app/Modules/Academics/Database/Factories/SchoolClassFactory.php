<?php

namespace App\Modules\Academics\Database\Factories;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Core\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'academic_year_id' => null,
            'name' => 'JSS'.fake()->numberBetween(1, 3),
            'arm' => strtoupper(fake()->unique()->lexify('??')),
            'capacity' => 30,
            'class_teacher_id' => null,
            'room' => 'Room '.fake()->numberBetween(100, 399),
            'status' => 'active',
        ];
    }

    public function forSchool(School|int $school): static
    {
        return $this->state(fn (): array => [
            'school_id' => $school instanceof School ? $school->getKey() : $school,
        ]);
    }
}
