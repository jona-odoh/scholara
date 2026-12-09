<?php

namespace App\Modules\SaaS\Database\Seeders;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Models\IdCard;
use App\Modules\SaaS\Services\CardService;
use App\Modules\SaaS\Services\CertificateService;
use Illuminate\Database\Seeder;

class IDCardSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null || IdCard::query()->forSchool($school->id)->exists()) {
            return;
        }

        $admin = User::query()->forSchool($school->id)->first();
        $students = Student::query()->forSchool($school->id)->orderBy('id')->limit(5)->get();

        $cardService = app(CardService::class);
        $certService = app(CertificateService::class);

        foreach ($students as $student) {
            $cardService->generateStudentIDCard($student->id);
        }

        $types = ['testimonial', 'character', 'merit'];
        foreach ($students->take(3) as $idx => $student) {
            $certService->generateCertificate($student->id, $types[$idx], null, $admin?->id);
        }
    }
}
