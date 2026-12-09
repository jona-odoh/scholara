<?php

namespace Database\Seeders;

use App\Modules\Academics\Database\Seeders\AcademicsSeeder;
use App\Modules\Admission\Database\Seeders\AdmissionSeeder;
use App\Modules\Attendance\Database\Seeders\AttendanceSeeder;
use App\Modules\Communication\Database\Seeders\CommunicationSeeder;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\ELearning\Database\Seeders\ELearningSeeder;
use App\Modules\Exams\Database\Seeders\ExamsSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\HR\Database\Seeders\HRSeeder;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            AcademicsSeeder::class,
            AdmissionSeeder::class,
            AttendanceSeeder::class,
            FinanceSeeder::class,
            ExamsSeeder::class,
            CommunicationSeeder::class,
            PortalSeeder::class,
            HRSeeder::class,
            ELearningSeeder::class,
        ]);
    }
}
