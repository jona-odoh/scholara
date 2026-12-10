<?php

namespace App\Modules\Parity\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Exams\Models\Result;
use App\Modules\SaaS\Services\SchoolStorageService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class BroadsheetService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * Master Broadsheet: Student | Subject scores | Total | Average | Position (filtered by Class + optional Section + Term).
     *
     * @return array{subjects: list<array{id: int, name: string}>, rows: list<array<string, mixed>>}
     */
    public function generateMasterBroadsheet(int $classId, ?int $sectionId, int $termId): array
    {
        /** @var SchoolClass $class */
        $class = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $class->school_id;

        $students = Student::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->when($sectionId !== null, fn ($q) => $q->where('section_id', $sectionId))
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        $results = Result::query()
            ->forSchool($schoolId)
            ->with('subject')
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id')->all())
            ->get();

        $subjectIds = $results->pluck('subject_id')->unique()->values()->all();
        $subjects = Subject::query()
            ->forSchool($schoolId)
            ->whereIn('id', $subjectIds)
            ->orderBy('name')
            ->get()
            ->map(fn (Subject $s): array => ['id' => (int) $s->id, 'name' => (string) $s->name])
            ->values()
            ->all();

        $byStudent = $results->groupBy('student_id');
        $rows = [];

        foreach ($students as $student) {
            $studentResults = $byStudent->get($student->id, collect())->keyBy('subject_id');
            $subjectScores = [];
            $sum = 0.0;
            $count = 0;

            foreach ($subjects as $sub) {
                $r = $studentResults->get($sub['id']);
                $score = $r ? (float) $r->total : null;
                $subjectScores[$sub['id']] = $score;
                if ($score !== null) {
                    $sum += $score;
                    $count++;
                }
            }

            $rows[] = [
                'student_id' => (int) $student->id,
                'admission_no' => $student->admission_no,
                'student_name' => $student->full_name,
                'scores' => $subjectScores,
                'total' => round($sum, 2),
                'average' => $count > 0 ? round($sum / $count, 2) : 0.0,
                'position' => null,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['average'] <=> $a['average']);
        foreach ($rows as $idx => &$row) {
            $row['position'] = ($idx > 0 && $rows[$idx - 1]['average'] === $row['average'])
                ? $rows[$idx - 1]['position']
                : $idx + 1;
        }
        unset($row);

        return ['subjects' => $subjects, 'rows' => $rows];
    }

    /**
     * Cumulative Broadsheet across up to 3 terms of an academic year.
     *
     * @return list<array<string, mixed>>
     */
    public function generateCumulativeBroadsheet(int $classId, ?int $sectionId, int $academicYearId): array
    {
        /** @var SchoolClass $class */
        $class = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $class->school_id;

        $terms = Term::query()
            ->forSchool($schoolId)
            ->where('academic_year_id', $academicYearId)
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $students = Student::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->when($sectionId !== null, fn ($q) => $q->where('section_id', $sectionId))
            ->where('status', 'active')
            ->get();

        $rows = [];
        foreach ($students as $student) {
            $termAverages = [];
            foreach ($terms as $term) {
                $avg = Result::query()
                    ->forSchool($schoolId)
                    ->where('student_id', $student->id)
                    ->where('class_id', $classId)
                    ->where('term_id', $term->id)
                    ->avg('total');
                $termAverages[$term->name] = $avg !== null ? round((float) $avg, 2) : 0.0;
            }
            $nonZero = array_filter($termAverages, fn (float $v): bool => $v > 0);
            $cumulative = count($nonZero) > 0 ? round(array_sum($nonZero) / count($nonZero), 2) : 0.0;

            $rows[] = [
                'student_id' => (int) $student->id,
                'student_name' => $student->full_name,
                'admission_no' => $student->admission_no,
                'term_averages' => $termAverages,
                'cumulative_average' => $cumulative,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['cumulative_average'] <=> $a['cumulative_average']);

        return $rows;
    }

    /**
     * Merit List: Top 10 students by average.
     *
     * @return list<array<string, mixed>>
     */
    public function generateMeritList(int $classId, ?int $sectionId, int $termId, int $limit = 10): array
    {
        $broadsheet = $this->generateMasterBroadsheet($classId, $sectionId, $termId);

        return array_slice($broadsheet['rows'], 0, $limit);
    }

    /**
     * Printable Subject Mark Sheet: Student | CA1 | CA2 | Exam | Total | Grade.
     *
     * @return Collection<int, Result>
     */
    public function generateMarkSheet(int $classId, ?int $sectionId, int $subjectId, int $termId): Collection
    {
        $class = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $class->school_id;

        return Result::query()
            ->forSchool($schoolId)
            ->with('student')
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('term_id', $termId)
            ->when($sectionId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('section_id', $sectionId)))
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Export Master Broadsheet as landscape A3 PDF saved in school's isolated report-cards/ folder.
     */
    public function exportBroadsheetPdf(int $classId, ?int $sectionId, int $termId): string
    {
        $class = SchoolClass::query()->withoutSchoolScope()->with('school')->findOrFail($classId);
        $term = Term::query()->withoutSchoolScope()->findOrFail($termId);
        $data = $this->generateMasterBroadsheet($classId, $sectionId, $termId);

        $pdf = Pdf::loadView('parity::pdf.broadsheet', [
            'school' => $class->school,
            'schoolClass' => $class,
            'term' => $term,
            'subjects' => $data['subjects'],
            'rows' => $data['rows'],
        ])->setPaper('a3', 'landscape');

        $relative = $this->storageService->storeFile(
            (int) $class->school_id,
            'report-cards',
            $pdf->output(),
            "broadsheet-c{$classId}-t{$termId}.pdf",
        );

        return storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative));
    }
}
