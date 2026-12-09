<?php

namespace App\Modules\Exams\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\ResultPin;
use App\Modules\Exams\Services\ResultService;
use Illuminate\Database\Seeder;

class ExamsSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        $resultService = app(ResultService::class);

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school, $resultService): void {
            $term = Term::query()->forSchool($school)->where('is_current', true)->first();
            $jss1A = SchoolClass::query()
                ->forSchool($school)
                ->where('name', 'JSS1')
                ->where('arm', 'A')
                ->first();
            $admin = User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();

            if ($term === null || $jss1A === null || $admin === null) {
                return;
            }

            $subjects = Subject::query()->forSchool($school)->take(8)->get();
            $students = Student::query()
                ->forSchool($school)
                ->where('class_id', $jss1A->getKey())
                ->where('status', 'active')
                ->orderBy('id')
                ->get();

            if ($subjects->isEmpty() || $students->isEmpty()) {
                return;
            }

            // 1. Create CA1, CA2, Exam assessments for 8 subjects in JSS1 A First Term & enter scores (40-95, some absent)
            foreach ($subjects as $sIdx => $subject) {
                $ca1 = $resultService->createAssessment($term->getKey(), $jss1A->getKey(), $subject->getKey(), 'ca1', 20, $admin->getKey());
                $ca2 = $resultService->createAssessment($term->getKey(), $jss1A->getKey(), $subject->getKey(), 'ca2', 20, $admin->getKey());
                $exam = $resultService->createAssessment($term->getKey(), $jss1A->getKey(), $subject->getKey(), 'exam', 60, $admin->getKey());

                foreach ($students as $stIdx => $student) {
                    // Mark 1 occasional absence on CA2
                    $isAbsentCa2 = ($sIdx === 7 && $stIdx === $students->count() - 1);

                    $totalTarget = random_int(40, 95);
                    $sCa1 = min(20, max(8, (int) round($totalTarget * 0.2)));
                    $sCa2 = $isAbsentCa2 ? null : min(20, max(8, (int) round($totalTarget * 0.2)));
                    $sExam = min(60, max(20, $totalTarget - $sCa1 - ($sCa2 ?? 0)));

                    $resultService->enterScore($ca1->getKey(), $student->getKey(), (float) $sCa1, $admin);
                    $resultService->enterScore($ca2->getKey(), $student->getKey(), $sCa2 !== null ? (float) $sCa2 : null, $admin, null, $isAbsentCa2);
                    $resultService->enterScore($exam->getKey(), $student->getKey(), (float) $sExam, $admin);
                }
            }

            // 2. Calculate results & publish for JSS1 A only
            $resultService->calculateClassResults($jss1A->getKey(), $term->getKey());
            $resultService->publishResults($jss1A->getKey(), $term->getKey(), $admin, generatePdfs: false);

            // 3. Generate 3 report card PDFs
            foreach ($students->take(3) as $student) {
                $resultService->generateReportCard($student->getKey(), $term->getKey());
            }

            // 4. Generate 20 result checker PINs
            if (ResultPin::query()->forSchool($school)->count() < 20) {
                $resultService->generatePins($term->getKey(), 20, $school->getKey());
            }
        });
    }
}
