<?php

namespace App\Modules\Core\Database\Factories;

use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = fake()->unique()->numberBetween(2020, 2099);

        return [
            'school_id' => School::factory(),
            'name' => "{$startYear}-".($startYear + 1),
            'start_date' => "{$startYear}-09-01",
            'end_date' => ($startYear + 1).'-06-30',
            'is_current' => false,
            'is_active' => true,
        ];
    }

    public function current(): static
    {
        return $this->state(fn (): array => [
            'is_current' => true,
            'is_active' => true,
        ]);
    }

    public function forSchool(School|int $school): static
    {
        return $this->state(fn (): array => [
            'school_id' => $school instanceof School ? $school->getKey() : $school,
        ]);
    }
}
