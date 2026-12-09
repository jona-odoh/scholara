<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AcademicYearService
{
    /**
     * @return Collection<int, AcademicYear>
     */
    public function listForSchool(int|School $school): Collection
    {
        return AcademicYear::query()
            ->forSchool($school)
            ->orderByDesc('start_date')
            ->get();
    }

    public function getCurrentForSchool(int|School $school): ?AcademicYear
    {
        return AcademicYear::query()
            ->forSchool($school)
            ->where('is_current', true)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int|School $school, array $data): AcademicYear
    {
        $schoolId = $school instanceof School ? $school->getKey() : $school;

        return DB::transaction(function () use ($schoolId, $data): AcademicYear {
            $isCurrent = (bool) ($data['is_current'] ?? false);

            if ($isCurrent) {
                AcademicYear::query()
                    ->forSchool($schoolId)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            return AcademicYear::query()
                ->forSchool($schoolId)
                ->create([
                    'school_id' => $schoolId,
                    'name' => $data['name'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'is_current' => $isCurrent,
                    'is_active' => $data['is_active'] ?? true,
                ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AcademicYear $academicYear, array $data): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data): AcademicYear {
            if (! empty($data['is_current'])) {
                AcademicYear::query()
                    ->forSchool($academicYear->school_id)
                    ->whereKeyNot($academicYear->getKey())
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $academicYear->fill($data);
            $academicYear->save();

            return $academicYear->refresh();
        });
    }

    public function setCurrent(AcademicYear $academicYear): AcademicYear
    {
        return $this->update($academicYear, [
            'is_current' => true,
            'is_active' => true,
        ]);
    }

    public function delete(AcademicYear $academicYear): bool
    {
        return (bool) $academicYear->delete();
    }
}
