<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CoreSeeder extends Seeder
{
    public const DEFAULT_ROLES = [
        'super_admin',
        'admin',
        'school_admin',
        'principal',
        'bursar',
        'hr',
        'teacher',
        'staff',
        'student',
        'parent',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $school = School::query()->firstOrCreate(
            ['code' => 'SCH001'],
            [
                'name' => 'Scholara Demo Academy',
                'slug' => 'scholara-demo-academy',
                'email' => 'admin@scholara.test',
                'phone' => '+1-555-0100',
                'timezone' => 'UTC',
                'currency' => 'USD',
                'is_active' => true,
            ],
        );

        app(TenantContext::class)->setSchool($school);

        foreach (self::DEFAULT_ROLES as $roleName) {
            Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'school_id' => $school->getKey(),
            ]);
        }

        AcademicYear::query()->forSchool($school)->firstOrCreate(
            [
                'school_id' => $school->getKey(),
                'name' => '2026-2027',
            ],
            [
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'is_current' => true,
                'is_active' => true,
            ],
        );

        $superAdmin = User::query()->withoutSchoolScope()->firstOrCreate(
            ['email' => 'superadmin@scholara.test'],
            [
                'school_id' => null,
                'name' => 'Platform Super Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        $schoolAdmin = User::query()->forSchool($school)->firstOrCreate(
            ['email' => 'admin@scholara.test'],
            [
                'school_id' => $school->getKey(),
                'name' => 'School Administrator',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ],
        );

        $schoolAdmin->assignRole('school_admin');
        $superAdmin->assignRole('super_admin');

        app(TenantContext::class)->clear();
    }
}
