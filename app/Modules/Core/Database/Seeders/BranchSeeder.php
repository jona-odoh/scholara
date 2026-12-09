<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\SchoolGroup;
use App\Modules\Core\Models\StudentTransfer;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BranchService;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $mainSchool = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($mainSchool === null) {
            return;
        }

        $owner = User::query()->withoutSchoolScope()->where('is_super_admin', true)->first()
            ?? User::query()->forSchool($mainSchool->id)->first();
        if ($owner === null) {
            return;
        }

        $branchService = app(BranchService::class);

        $group = SchoolGroup::query()->where('name', 'Lagos Schools Group')->first();
        if ($group === null) {
            $group = $branchService->createSchoolGroup(
                ownerId: (int) $owner->id,
                name: 'Lagos Schools Group',
                plan: 'premium',
                maxSchools: 10,
                maxStudents: 5000,
            );
        }

        // Attach main demo school as Lekki Main Branch
        if ($mainSchool->school_group_id === null) {
            $mainSchool->update([
                'school_group_id' => $group->id,
                'branch_code' => 'LEK-01',
                'is_main_branch' => true,
            ]);
        }

        // Create Ikeja Branch if not exists
        $ikejaBranch = School::query()
            ->where('school_group_id', $group->id)
            ->where('branch_code', 'IKE-02')
            ->first();

        if ($ikejaBranch === null) {
            $ikejaBranch = $branchService->createBranch(
                groupId: (int) $group->id,
                data: [
                    'name' => 'Scholara Ikeja Branch',
                    'branch_code' => 'IKE-02',
                    'address' => '14 Isaac John Street, Ikeja GRA, Lagos',
                    'email' => 'ikeja@scholara.test',
                    'phone' => '+2348090002222',
                ],
                copySettings: true,
            );
        }

        // Transfer 1 non-primary demo student from Main (Lekki) to Branch (Ikeja) with transfer log
        if (! StudentTransfer::query()->withoutSchoolScope()->exists()) {
            $studentToTransfer = Student::query()
                ->forSchool($mainSchool->id)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first();

            if ($studentToTransfer !== null) {
                $branchService->transferStudent(
                    studentId: (int) $studentToTransfer->id,
                    fromSchoolId: (int) $mainSchool->id,
                    toSchoolId: (int) $ikejaBranch->id,
                    reason: 'Family relocated to Ikeja GRA',
                    transferredBy: (int) $owner->id,
                );
            }
        }

        // Create demo Sanctum API token for parent1 if not already present
        $parent = User::query()
            ->forSchool($mainSchool->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'parent'))
            ->first();

        if ($parent !== null && $parent->tokens()->where('name', 'demo-mobile-token')->doesntExist()) {
            $parent->createToken('demo-mobile-token', ['parent']);
        }
    }
}
