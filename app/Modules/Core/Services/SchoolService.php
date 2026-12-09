<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class SchoolService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @return LengthAwarePaginator<int, School>
     */
    public function paginate(?bool $onlyActive = null, int $perPage = 15): LengthAwarePaginator
    {
        return School::query()
            ->when($onlyActive !== null, fn ($query) => $query->where('is_active', $onlyActive))
            ->latest()
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, School>
     */
    public function allActive(): Collection
    {
        return School::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): School
    {
        return School::query()->findOrFail($id);
    }

    public function findBySlug(string $slug): School
    {
        return School::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * Create a new school, provision its default tenant roles, and optionally
     * bootstrap an initial academic year and school administrator.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $adminData
     * @param  array<string, mixed>|null  $academicYearData
     */
    public function create(
        array $data,
        ?array $adminData = null,
        ?array $academicYearData = null,
    ): School {
        return DB::transaction(function () use ($data, $adminData, $academicYearData): School {
            $payload = [
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $this->generateUniqueSlug((string) $data['name']),
                'code' => $data['code'] ?? $this->generateUniqueCode((string) $data['name']),
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'domain' => $data['domain'] ?? null,
                'logo_path' => $data['logo_path'] ?? null,
                'timezone' => $data['timezone'] ?? 'UTC',
                'currency' => strtoupper((string) ($data['currency'] ?? 'USD')),
                'settings' => $data['settings'] ?? [],
                'is_active' => $data['is_active'] ?? true,
            ];

            $school = School::query()->create($payload);

            $this->provisionDefaultRoles($school);

            if ($academicYearData !== null) {
                AcademicYear::query()->forSchool($school)->create([
                    'school_id' => $school->getKey(),
                    'name' => $academicYearData['name'],
                    'start_date' => $academicYearData['start_date'],
                    'end_date' => $academicYearData['end_date'],
                    'is_current' => $academicYearData['is_current'] ?? true,
                    'is_active' => $academicYearData['is_active'] ?? true,
                ]);
            }

            if ($adminData !== null) {
                $this->tenantContext->runFor($school->getKey(), function () use ($school, $adminData): void {
                    $admin = User::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'name' => $adminData['name'],
                        'email' => $adminData['email'],
                        'phone' => $adminData['phone'] ?? null,
                        'password' => Hash::make((string) $adminData['password']),
                        'is_active' => true,
                        'is_super_admin' => false,
                    ]);

                    $admin->assignRole('school_admin');
                });
            }

            return $school->fresh(['currentAcademicYear']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(School $school, array $data): School
    {
        return DB::transaction(function () use ($school, $data): School {
            if (isset($data['currency'])) {
                $data['currency'] = strtoupper((string) $data['currency']);
            }

            $school->fill($data);
            $school->save();

            return $school->refresh();
        });
    }

    public function setActiveStatus(School $school, bool $isActive): School
    {
        $school->is_active = $isActive;
        $school->save();

        return $school->refresh();
    }

    public function delete(School $school): bool
    {
        return (bool) $school->delete();
    }

    public function provisionDefaultRoles(School $school): void
    {
        foreach (CoreSeeder::DEFAULT_ROLES as $roleName) {
            Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'school_id' => $school->getKey(),
            ]);
        }
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (School::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    protected function generateUniqueCode(string $name): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'SCH', 0, 3));
        $prefix = str_pad($prefix, 3, 'X');

        do {
            $code = $prefix.random_int(100, 999);
        } while (School::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
