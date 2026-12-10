<?php

namespace Database\Seeders;

use App\Modules\Academics\Database\Seeders\AcademicsSeeder;
use App\Modules\Admission\Database\Seeders\AdmissionSeeder;
use App\Modules\AI\Database\Seeders\AISeeder;
use App\Modules\Attendance\Database\Seeders\AttendanceSeeder;
use App\Modules\Communication\Database\Seeders\CommunicationSeeder;
use App\Modules\Core\Database\Seeders\BranchSeeder;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Database\Seeders\RolesSeeder;
use App\Modules\ELearning\Database\Seeders\ELearningSeeder;
use App\Modules\Exams\Database\Seeders\ExamsSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\Hostel\Database\Seeders\HostelSeeder;
use App\Modules\HR\Database\Seeders\HRSeeder;
use App\Modules\Library\Database\Seeders\LibrarySeeder;
use App\Modules\Parity\Database\Seeders\ParitySeeder;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\SaaS\Database\Seeders\FrontOfficeSeeder;
use App\Modules\SaaS\Database\Seeders\IDCardSeeder;
use App\Modules\SaaS\Database\Seeders\OnboardingSeeder;
use App\Modules\SaaS\Database\Seeders\SaaSSeeder;
use App\Modules\SaaS\Database\Seeders\ScratchCardSeeder;
use App\Modules\Timetable\Database\Seeders\TimetableSeeder;
use App\Modules\Transport\Database\Seeders\TransportSeeder;
use App\Modules\Universal\Database\Seeders\UniversalSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            RolesSeeder::class,
            AcademicsSeeder::class,
            AdmissionSeeder::class,
            AttendanceSeeder::class,
            FinanceSeeder::class,
            ExamsSeeder::class,
            CommunicationSeeder::class,
            PortalSeeder::class,
            HRSeeder::class,
            ELearningSeeder::class,
            TimetableSeeder::class,
            LibrarySeeder::class,
            TransportSeeder::class,
            HostelSeeder::class,
            AISeeder::class,
            BranchSeeder::class,
            UniversalSeeder::class,
            OnboardingSeeder::class,
            SaaSSeeder::class,
            FrontOfficeSeeder::class,
            ScratchCardSeeder::class,
            IDCardSeeder::class,
            ParitySeeder::class,
        ]);
    }
}
