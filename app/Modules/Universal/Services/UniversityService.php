<?php

namespace App\Modules\Universal\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\UniversityCourse;
use App\Modules\Universal\Models\UniversityEnrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class UniversityService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SchoolTypeService $schoolTypeService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCourse(array $data): UniversityCourse
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return UniversityCourse::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'code' => strtoupper(trim((string) $data['code'])),
            'title' => trim((string) $data['title']),
            'credit_units' => max(1, (int) ($data['credit_units'] ?? 3)),
            'semester' => strtolower((string) ($data['semester'] ?? 'first')),
            'level' => (int) ($data['level'] ?? 100),
            'department' => trim((string) $data['department']),
            'lecturer_id' => $data['lecturer_id'] ?? null,
        ]);
    }

    /**
     * Enroll a student in a university course for a semester & academic year.
     */
    public function enrollStudent(
        int $studentId,
        int $courseId,
        string $semester,
        int $academicYearId,
        ?float $courseworkScore = null,
        ?float $examScore = null,
    ): UniversityEnrollment {
        /** @var UniversityCourse $course */
        $course = UniversityCourse::query()->withoutSchoolScope()->findOrFail($courseId);
        $schoolId = (int) $course->school_id;

        Student::query()->forSchool($schoolId)->findOrFail($studentId);
        AcademicYear::query()->forSchool($schoolId)->findOrFail($academicYearId);

        $grade = null;
        $gradePoint = null;
        $totalScore = null;
        $status = 'enrolled';

        if ($courseworkScore !== null || $examScore !== null) {
            $cw = (float) ($courseworkScore ?? 0);
            $ex = (float) ($examScore ?? 0);

            if ($cw < 0 || $cw > 40 || $ex < 0 || $ex > 60) {
                throw ValidationException::withMessages([
                    'score' => ['Coursework must be 0-40 and Exam must be 0-60.'],
                ]);
            }

            $totalScore = round($cw + $ex, 2);
            $mapped = $this->schoolTypeService->mapUniversityGrade($totalScore);
            $grade = $mapped['grade'];
            $gradePoint = $mapped['point'];
            $status = 'completed';
        }

        return UniversityEnrollment::query()->forSchool($schoolId)->updateOrCreate(
            [
                'school_id' => $schoolId,
                'student_id' => $studentId,
                'university_course_id' => $courseId,
                'semester' => strtolower($semester),
            ],
            [
                'academic_year_id' => $academicYearId,
                'coursework_score' => $courseworkScore,
                'exam_score' => $examScore,
                'total_score' => $totalScore,
                'grade' => $grade,
                'grade_point' => $gradePoint,
                'status' => $status,
            ],
        );
    }

    /**
     * Weighted GPA for a specific semester: sum(grade_point * credit_units) / sum(credit_units).
     */
    public function calculateGPA(int $studentId, string $semester, ?int $academicYearId = null): float
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        $enrollments = UniversityEnrollment::query()
            ->forSchool((int) $student->school_id)
            ->with('course')
            ->where('student_id', $studentId)
            ->where('semester', strtolower($semester))
            ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->whereNotNull('grade_point')
            ->where('status', '!=', 'dropped')
            ->get();

        return $this->computeWeightedGpa($enrollments);
    }

    /**
     * Cumulative GPA across all completed/graded semesters for a student.
     */
    public function calculateCGPA(int $studentId): float
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        $enrollments = UniversityEnrollment::query()
            ->forSchool((int) $student->school_id)
            ->with('course')
            ->where('student_id', $studentId)
            ->whereNotNull('grade_point')
            ->where('status', '!=', 'dropped')
            ->get();

        return $this->computeWeightedGpa($enrollments);
    }

    /**
     * Generate an official University Academic Transcript PDF.
     */
    public function generateTranscript(int $studentId): string
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->with('school')->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        $enrollments = UniversityEnrollment::query()
            ->forSchool($schoolId)
            ->with(['course', 'academicYear'])
            ->where('student_id', $studentId)
            ->where('status', '!=', 'dropped')
            ->orderBy('academic_year_id')
            ->orderBy('semester')
            ->get();

        $bySemester = $enrollments->groupBy(fn (UniversityEnrollment $e): string => ($e->academicYear?->name ?? 'Session').' — '.ucfirst($e->semester).' Semester');
        $semesterSummaries = [];

        foreach ($bySemester as $label => $rows) {
            $semesterSummaries[$label] = [
                'courses' => $rows,
                'gpa' => $this->computeWeightedGpa($rows),
                'units' => (int) $rows->sum(fn (UniversityEnrollment $e): int => (int) ($e->course?->credit_units ?? 0)),
            ];
        }

        $cgpa = $this->calculateCGPA($studentId);

        $directory = storage_path('app/transcripts');
        File::ensureDirectoryExists($directory);

        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $student->admission_no) ?: (string) $student->id;
        $fullPath = $directory.DIRECTORY_SEPARATOR."transcript-{$safeNo}.pdf";

        $pdf = Pdf::loadView('universal::transcript', [
            'school' => $student->school,
            'student' => $student,
            'semesterSummaries' => $semesterSummaries,
            'cgpa' => $cgpa,
        ])->setPaper('a4', 'portrait');

        File::put($fullPath, $pdf->output());

        return $fullPath;
    }

    /**
     * @param  iterable<UniversityEnrollment>  $enrollments
     */
    protected function computeWeightedGpa(iterable $enrollments): float
    {
        $totalPoints = 0.0;
        $totalUnits = 0;

        foreach ($enrollments as $enrollment) {
            $units = (int) ($enrollment->course?->credit_units ?? 0);
            if ($units <= 0 || $enrollment->grade_point === null) {
                continue;
            }

            $totalPoints += ((float) $enrollment->grade_point) * $units;
            $totalUnits += $units;
        }

        if ($totalUnits === 0) {
            return 0.0;
        }

        return round($totalPoints / $totalUnits, 2);
    }
}
