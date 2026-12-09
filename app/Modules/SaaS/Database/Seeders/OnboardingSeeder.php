<?php

namespace App\Modules\SaaS\Database\Seeders;

use App\Modules\Core\Models\School;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Database\Seeder;

class OnboardingSeeder extends Seeder
{
    public function run(): void
    {
        $storage = app(SchoolStorageService::class);

        foreach (School::query()->get() as $school) {
            $storage->ensureSchoolFolders((int) $school->id);
        }
    }
}
