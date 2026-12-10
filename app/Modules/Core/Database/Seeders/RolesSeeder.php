<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Core\Models\School;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    /** @var list<string> */
    public const NINE_ROLES = [
        'super_admin',
        'school_admin',
        'teacher',
        'student',
        'guardian',
        'bursar',
        'librarian',
        'receptionist',
        'staff',
    ];

    /** @var list<string> */
    public const MODULES = [
        'academic',
        'student',
        'attendance',
        'exam',
        'accounting',
        'payroll',
        'leave',
        'library',
        'hostel',
        'transport',
        'frontoffice',
        'assignment',
        'communication',
        'cms',
        'report',
        'setting',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = [];
        foreach (self::MODULES as $module) {
            foreach (['view', 'add', 'edit', 'delete'] as $action) {
                $name = "{$module}.{$action}";
                Permission::findOrCreate($name, 'web');
                $allPermissions[] = $name;
            }
        }

        $school = School::query()->first();
        if ($school === null) {
            return;
        }

        $tenantContext = app(TenantContext::class);
        $tenantContext->setSchoolId($school->id);

        $matrix = [
            'super_admin' => $allPermissions,
            'school_admin' => $allPermissions,
            'teacher' => ['attendance.view', 'attendance.add', 'exam.view', 'exam.add', 'exam.edit', 'assignment.view', 'assignment.add', 'assignment.edit', 'academic.view', 'communication.view', 'communication.add', 'leave.view', 'leave.add'],
            'student' => ['academic.view', 'exam.view', 'assignment.view', 'accounting.view', 'communication.view'],
            'guardian' => ['student.view', 'attendance.view', 'exam.view', 'accounting.view', 'communication.view', 'communication.add'],
            'bursar' => ['accounting.view', 'accounting.add', 'accounting.edit', 'payroll.view', 'payroll.add', 'payroll.edit', 'report.view'],
            'librarian' => ['library.view', 'library.add', 'library.edit', 'library.delete', 'report.view'],
            'receptionist' => ['frontoffice.view', 'frontoffice.add', 'frontoffice.edit', 'frontoffice.delete'],
            'staff' => ['leave.view', 'leave.add', 'communication.view'],
        ];

        foreach (self::NINE_ROLES as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'school_id' => $school->id,
            ]);
            $role->syncPermissions($matrix[$roleName] ?? []);
        }

        $tenantContext->clear();
    }
}
