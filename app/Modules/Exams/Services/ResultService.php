<?php

namespace App\Modules\Exams\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Assessment;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Models\Result;
use App\Modules\Exams\Models\ResultPin;
use App\Modules\Exams\Models\Score;
use App\Modules\Exams\Models\ScoreAudit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResultService
{
    public const DEFAULT_MAX_SCORES = [
        'ca1' => 20,
        'ca2' => 20,
        'exam' => 60,
        'practical' => 20,
        'midterm' => 20,
    ];

    public const DEFAULT_PSYCHOMOTOR = [
        'Neatness' => 4,
        'Punctuality' => 4,
        'Honesty' => 5,
        'Leadership' => 4,
        'Attentiveness' => 4,
    ];

    public function __construct(
        protected TenantContext $tenantContext,
        protected AttendanceService $attendanceService,
        protected ReportCardService $reportCardService,
    ) {}

    public static function grade(float $total): string
    {
        return match (true) {
            $total >= 70 => 'A',
            $total >= 60 => 'B',
            $total >= 50 => 'C',
            $total >= 40 => 'D',
            $total >= 30 => 'E',
            default => 'F',
        };
    }

    public static function remarkForGrade(string $grade): string
    {
        return match ($grade) {
            'A' => 'Excellent',
            'B' => 'Very Good',
            'C' => 'Good',
            'D' => 'Fair',
            'E' => 'Pass',
            default => 'Fail',
        };
    }

    public function createAssessment(
        int $termId,
        int $classId,
        int $subjectId,
        string $type,
        ?int $maxScore = null,
        ?int $createdBy = null,
    ): Assessment {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;

        return Assessment::query()->forSchool($schoolId)->firstOrCreate(
            [
                'school_id' => $schoolId,
                'term_id' => $termId,
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'type' => $type,
            ],
            [
                'max_score' => $maxScore ?? (self::DEFAULT_MAX_SCORES[$type] ?? 20),
                'created_by' => $createdBy ?? Auth::id(),
            ],
        );
    }

    /**
     * Enter or update a single student score with strict authorization,
     * publish-lock check, bounds validation, and immutable ScoreAudit trail.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function enterScore(
        int $assessmentId,
        int $studentId,
        ?float $score,
        User $enteredBy,
        ?string $reason = null,
        bool $isAbsent = false,
    ): Score {
        /** @var Assessment $assessment */
        $assessment = Assessment::query()->withoutSchoolScope()->findOrFail($assessmentId);
        $schoolId = (int) $assessment->school_id;

        $allowed = $this->tenantContext->runFor(
            $schoolId,
            fn (): bool => Gate::forUser($enteredBy)->allows('enterScore', $assessment),
        );

        if (! $allowed) {
            throw new AuthorizationException('You are not assigned to enter scores for this class and subject.');
        }

        // Check if result is already published (locked)
        $isLocked = Result::query()
            ->forSchool($schoolId)
            ->where('term_id', $assessment->term_id)
            ->where('class_id', $assessment->class_id)
            ->where('subject_id', $assessment->subject_id)
            ->where('is_published', true)
            ->exists();

        if ($isLocked) {
            throw ValidationException::withMessages([
                'score' => ['Result locked: scores cannot be modified after results are published.'],
            ]);
        }

        if (! $isAbsent) {
            if ($score === null || $score < 0 || $score > (float) $assessment->max_score) {
                throw ValidationException::withMessages([
                    'score' => ["Score must be between 0 and {$assessment->max_score}."],
                ]);
            }
        } else {
            $score = null;
        }

        return DB::transaction(function () use ($assessment, $schoolId, $studentId, $score, $enteredBy, $reason, $isAbsent): Score {
            $existing = Score::query()
                ->forSchool($schoolId)
                ->where('assessment_id', $assessment->getKey())
                ->where('student_id', $studentId)
                ->first();

            if ($existing !== null) {
                $oldScore = $existing->score !== null ? (float) $existing->score : null;

                $existing->update([
                    'score' => $score,
                    'max_score' => $assessment->max_score,
                    'is_absent' => $isAbsent,
                    'entered_by' => $enteredBy->getKey(),
                    'entered_at' => now(),
                ]);

                if ($oldScore !== $score) {
                    ScoreAudit::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'score_id' => $existing->getKey(),
                        'old_score' => $oldScore,
                        'new_score' => $score,
                        'changed_by' => $enteredBy->getKey(),
                        'reason' => $reason ?? 'Score updated',
                        'ip_address' => request()?->ip(),
                        'created_at' => now(),
                    ]);
                }

                return $existing->refresh();
            }

            return Score::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'assessment_id' => $assessment->getKey(),
                'student_id' => $studentId,
                'score' => $score,
                'max_score' => $assessment->max_score,
                'is_absent' => $isAbsent,
                'entered_by' => $enteredBy->getKey(),
                'entered_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<int|string, float|int|string|null>  $studentScores  [student_id => score]
     *
     * @throws AuthorizationException|ValidationException
     */
    public function enterBulkScores(
        int $assessmentId,
        array $studentScores,
        User $enteredBy,
        ?string $reason = null,
    ): int {
        return DB::transaction(function () use ($assessmentId, $studentScores, $enteredBy, $reason): int {
            $count = 0;

            foreach ($studentScores as $studentId => $rawScore) {
                $isAbsent = $rawScore === null || $rawScore === '';
                $numericScore = $isAbsent ? null : (float) $rawScore;

                $this->enterScore(
                    assessmentId: $assessmentId,
                    studentId: (int) $studentId,
                    score: $numericScore,
                    enteredBy: $enteredBy,
                    reason: $reason,
                    isAbsent: $isAbsent,
                );
                $count++;
            }

            return $count;
        });
    }

    /**
     * Calculate and upsert subject Results + subject positions + term average
     * for a student in a class and term.
     *
     * @return Collection<int, Result>
     */
    public function calculateResult(int $studentId, int $termId, int $classId): Collection
    {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->with('school')->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;

        $effectiveType = app(\App\Modules\Universal\Services\SchoolTypeService::class)
            ->resolveEffectiveType($schoolClass->school, $schoolClass);

        // Montessori & Special Needs do not produce numeric A-F grade tables or comparative rankings
        if (in_array($effectiveType, ['montessori', 'special_needs'], true)) {
            return new Collection;
        }

        $assessments = Assessment::query()
            ->forSchool($schoolId)
            ->where('term_id', $termId)
            ->where('class_id', $classId)
            ->get();

        $subjectIds = $assessments->pluck('subject_id')->unique()->values();

        if ($subjectIds->isEmpty()) {
            return new Collection;
        }

        $scores = Score::query()
            ->forSchool($schoolId)
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->where('student_id', $studentId)
            ->get()
            ->keyBy('assessment_id');

        $assessmentMap = $assessments->groupBy('subject_id');

        DB::transaction(function () use ($schoolId, $studentId, $termId, $classId, $subjectIds, $assessmentMap, $scores): void {
            $totals = [];

            foreach ($subjectIds as $subjectId) {
                $subjectAssessments = $assessmentMap->get($subjectId, collect());
                $buckets = ['ca1' => null, 'ca2' => null, 'exam' => null, 'practical' => null];

                foreach ($subjectAssessments as $assessment) {
                    $scoreRow = $scores->get($assessment->getKey());
                    $value = ($scoreRow !== null && ! $scoreRow->is_absent && $scoreRow->score !== null)
                        ? (float) $scoreRow->score
                        : null;

                    if (array_key_exists($assessment->type, $buckets)) {
                        $buckets[$assessment->type] = $value;
                    }
                }

                $total = round(
                    ($buckets['ca1'] ?? 0.0)
                    + ($buckets['ca2'] ?? 0.0)
                    + ($buckets['exam'] ?? 0.0)
                    + ($buckets['practical'] ?? 0.0),
                    2,
                );

                $grade = self::grade($total);
                $totals[] = $total;

                Result::query()->forSchool($schoolId)->updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'student_id' => $studentId,
                        'term_id' => $termId,
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                    ],
                    [
                        'ca1' => $buckets['ca1'],
                        'ca2' => $buckets['ca2'],
                        'exam' => $buckets['exam'],
                        'practical' => $buckets['practical'],
                        'total' => $total,
                        'grade' => $grade,
                        'remark' => self::remarkForGrade($grade),
                    ],
                );
            }

            $average = count($totals) > 0 ? round(array_sum($totals) / count($totals), 2) : 0.0;

            Result::query()
                ->forSchool($schoolId)
                ->where('student_id', $studentId)
                ->where('term_id', $termId)
                ->where('class_id', $classId)
                ->update(['average' => $average]);

            // Update subject positions for all subjects in this class+term (handling ties)
            foreach ($subjectIds as $subjectId) {
                $this->rankSubjectResults($schoolId, $classId, $termId, (int) $subjectId);
            }
        });

        return Result::query()
            ->forSchool($schoolId)
            ->with('subject')
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('class_id', $classId)
            ->get();
    }

    /**
     * Calculate results and class positions for every active student in a class.
     */
    public function calculateClassResults(int $classId, int $termId): int
    {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $students = Student::query()
            ->forSchool($schoolClass->school_id)
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->get();

        foreach ($students as $student) {
            $this->calculateResult($student->getKey(), $termId, $classId);
        }

        $this->calculatePositions($classId, $termId);

        return $students->count();
    }

    /**
     * Rank all students in a class+term by their term average (standard competition ranking:
     * ties share the same position and skip the next rank, e.g. 1, 1, 3).
     *
     * @return array<int, array{student_id: int, average: float, position: int}>
     */
    public function calculatePositions(int $classId, int $termId): array
    {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;

        $rows = Result::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->selectRaw('student_id, AVG(total) as avg_total')
            ->groupBy('student_id')
            ->orderByDesc('avg_total')
            ->get();

        $totalStudents = $rows->count();
        $ranked = [];
        $previousAvg = null;
        $currentPosition = 0;

        foreach ($rows as $index => $row) {
            $avg = round((float) $row->avg_total, 2);

            if ($previousAvg === null || $avg < $previousAvg) {
                $currentPosition = $index + 1;
                $previousAvg = $avg;
            }

            $studentId = (int) $row->student_id;

            Result::query()
                ->forSchool($schoolId)
                ->where('student_id', $studentId)
                ->where('class_id', $classId)
                ->where('term_id', $termId)
                ->update(['average' => $avg]);

            ReportCard::query()
                ->forSchool($schoolId)
                ->where('student_id', $studentId)
                ->where('class_id', $classId)
                ->where('term_id', $termId)
                ->update([
                    'average' => $avg,
                    'position' => $currentPosition,
                    'total_students' => $totalStudents,
                ]);

            $ranked[$studentId] = [
                'student_id' => $studentId,
                'average' => $avg,
                'position' => $currentPosition,
            ];
        }

        return $ranked;
    }

    /**
     * Build/update a student's ReportCard (with AttendanceService percentage,
     * psychomotor ratings, and AI-placeholder remark) and generate its PDF.
     *
     * @param  array<string, int>|null  $psychomotor
     */
    public function generateReportCard(
        int $studentId,
        int $termId,
        ?array $psychomotor = null,
        ?string $teacherRemark = null,
        ?string $principalRemark = null,
    ): ReportCard {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;
        $classId = (int) $student->class_id;

        $positions = $this->calculatePositions($classId, $termId);
        $studentStats = $positions[$studentId] ?? ['average' => 0.0, 'position' => null];
        $totalStudents = max(count($positions), Student::query()->forSchool($schoolId)->where('class_id', $classId)->count());
        $attendancePct = $this->attendanceService->getAttendancePercentage($studentId, $termId);

        $isPublished = Result::query()
            ->forSchool($schoolId)
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->where('class_id', $classId)
            ->where('is_published', true)
            ->exists();

        $reportCard = ReportCard::query()->forSchool($schoolId)->updateOrCreate(
            [
                'school_id' => $schoolId,
                'student_id' => $studentId,
                'term_id' => $termId,
                'class_id' => $classId,
            ],
            [
                'average' => $studentStats['average'],
                'position' => $studentStats['position'],
                'total_students' => $totalStudents,
                'attendance_percentage' => $attendancePct,
                'teacher_remark' => $teacherRemark ?? 'Good performance',
                'principal_remark' => $principalRemark ?? 'Keep up the commendable effort.',
                'psychomotor' => $psychomotor ?? self::DEFAULT_PSYCHOMOTOR,
                'is_published' => $isPublished,
            ],
        );

        $this->reportCardService->generatePDF($reportCard);

        return $reportCard->refresh();
    }

    /**
     * Publish results and report cards for a class+term (Principal/Admin only).
     * Locks scores against further edits.
     *
     * @throws AuthorizationException
     */
    public function publishResults(int $classId, int $termId, User $publisher, bool $generatePdfs = true): int
    {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;

        $allowed = $this->tenantContext->runFor(
            $schoolId,
            fn (): bool => Gate::forUser($publisher)->allows('publish', [Result::class, $schoolId]),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only Principal or Admin can publish results.');
        }

        $this->calculatePositions($classId, $termId);

        $updatedCount = Result::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->update([
                'is_published' => true,
                'published_by' => $publisher->getKey(),
                'published_at' => now(),
            ]);

        ReportCard::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->update(['is_published' => true]);

        if ($generatePdfs) {
            $studentIds = Result::query()
                ->forSchool($schoolId)
                ->where('class_id', $classId)
                ->where('term_id', $termId)
                ->distinct()
                ->pluck('student_id');

            foreach ($studentIds as $studentId) {
                $this->generateReportCard((int) $studentId, $termId);
            }
        }

        Log::info('Results published', [
            'school_id' => $schoolId,
            'class_id' => $classId,
            'term_id' => $termId,
            'published_by' => $publisher->getKey(),
            'results_count' => $updatedCount,
        ]);

        return $updatedCount;
    }

    /**
     * Unpublish results (Principal/Admin only), unlocking scores for corrections.
     *
     * @throws AuthorizationException
     */
    public function unpublishResults(int $classId, int $termId, string $reason, User $actor): int
    {
        $schoolClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $schoolId = (int) $schoolClass->school_id;

        $allowed = $this->tenantContext->runFor(
            $schoolId,
            fn (): bool => Gate::forUser($actor)->allows('unpublish', [Result::class, $schoolId]),
        );

        if (! $allowed) {
            throw new AuthorizationException('Only Principal or Admin can unpublish results.');
        }

        $count = Result::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->update([
                'is_published' => false,
                'published_by' => null,
                'published_at' => null,
            ]);

        ReportCard::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->update(['is_published' => false]);

        Log::warning('Results unpublished', [
            'school_id' => $schoolId,
            'class_id' => $classId,
            'term_id' => $termId,
            'unpublished_by' => $actor->getKey(),
            'reason' => $reason,
        ]);

        return $count;
    }

    /**
     * Promote students with term average >= 50 to $nextClassId; students < 50 repeat.
     * Requires explicit admin confirmation ($confirm = true).
     *
     * @return array{promoted: list<int>, repeated: list<int>}
     *
     * @throws ValidationException
     */
    public function promoteStudents(int $classId, int $termId, int $nextClassId, bool $confirm = false): array
    {
        if (! $confirm) {
            throw ValidationException::withMessages([
                'confirm' => ['Explicit admin confirmation is required before promoting students.'],
            ]);
        }

        $fromClass = SchoolClass::query()->withoutSchoolScope()->findOrFail($classId);
        $toClass = SchoolClass::query()->forSchool($fromClass->school_id)->findOrFail($nextClassId);
        $schoolId = (int) $fromClass->school_id;

        $averages = Result::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->selectRaw('student_id, AVG(total) as avg_total')
            ->groupBy('student_id')
            ->get();

        $promoted = [];
        $repeated = [];

        DB::transaction(function () use ($averages, $toClass, &$promoted, &$repeated): void {
            foreach ($averages as $row) {
                $studentId = (int) $row->student_id;
                $avg = round((float) $row->avg_total, 2);

                if ($avg >= 50.0) {
                    Student::query()->withoutSchoolScope()
                        ->whereKey($studentId)
                        ->update([
                            'class_id' => $toClass->getKey(),
                            'arm' => $toClass->arm !== 'None' ? $toClass->arm : null,
                        ]);
                    $promoted[] = $studentId;
                } else {
                    $repeated[] = $studentId;
                }
            }
        });

        Log::info('Student promotion executed', [
            'school_id' => $schoolId,
            'from_class_id' => $classId,
            'to_class_id' => $nextClassId,
            'term_id' => $termId,
            'promoted_count' => count($promoted),
            'repeated_count' => count($repeated),
        ]);

        return [
            'promoted' => $promoted,
            'repeated' => $repeated,
        ];
    }

    /**
     * Generate bulk result checker PINs for a term.
     *
     * @return Collection<int, ResultPin>
     */
    public function generatePins(int $termId, int $count = 100, ?int $schoolId = null, ?string $expiresAt = null): Collection
    {
        $term = Term::query()->withoutSchoolScope()->findOrFail($termId);
        $resolvedSchoolId = $schoolId ?? (int) $term->school_id;
        $expiry = $expiresAt ?? now()->addMonths(6);

        $created = new Collection;

        DB::transaction(function () use ($resolvedSchoolId, $termId, $count, $expiry, $created): void {
            for ($i = 0; $i < $count; $i++) {
                do {
                    $pin = 'PIN-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
                } while (ResultPin::query()->withoutSchoolScope()->where('pin_code', $pin)->exists());

                $created->push(ResultPin::query()->forSchool($resolvedSchoolId)->create([
                    'school_id' => $resolvedSchoolId,
                    'pin_code' => $pin,
                    'student_id' => null,
                    'term_id' => $termId,
                    'is_used' => false,
                    'expires_at' => $expiry,
                ]));
            }
        });

        return $created;
    }

    /**
     * Public Result Checker: validates PIN (exists, unused, unexpired), student,
     * and published results, marks PIN as used, and returns results + report card.
     *
     * @return array{student: Student, term: Term, results: Collection<int, Result>, report_card: ?ReportCard}
     *
     * @throws ValidationException
     */
    public function checkResult(string $pinCode, string $admissionNo): array
    {
        $pin = ResultPin::query()
            ->withoutSchoolScope()
            ->with('term')
            ->where('pin_code', trim($pinCode))
            ->first();

        if ($pin === null) {
            throw ValidationException::withMessages([
                'pin_code' => ['Invalid result checker PIN.'],
            ]);
        }

        if ($pin->is_used) {
            throw ValidationException::withMessages([
                'pin_code' => ['This result checker PIN has already been used.'],
            ]);
        }

        if ($pin->expires_at !== null && $pin->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'pin_code' => ['This result checker PIN has expired.'],
            ]);
        }

        $student = Student::query()
            ->forSchool($pin->school_id)
            ->with(['school', 'schoolClass'])
            ->where('admission_no', trim($admissionNo))
            ->first();

        if ($student === null) {
            throw ValidationException::withMessages([
                'admission_no' => ['Student admission number not found.'],
            ]);
        }

        if ($pin->student_id !== null && (int) $pin->student_id !== (int) $student->getKey()) {
            throw ValidationException::withMessages([
                'pin_code' => ['This PIN does not belong to the specified student.'],
            ]);
        }

        $results = Result::query()
            ->forSchool($pin->school_id)
            ->with('subject')
            ->where('student_id', $student->getKey())
            ->where('term_id', $pin->term_id)
            ->where('is_published', true)
            ->orderBy('subject_id')
            ->get();

        if ($results->isEmpty()) {
            throw ValidationException::withMessages([
                'admission_no' => ['No published results found for this student and term.'],
            ]);
        }

        $reportCard = ReportCard::query()
            ->forSchool($pin->school_id)
            ->where('student_id', $student->getKey())
            ->where('term_id', $pin->term_id)
            ->where('is_published', true)
            ->first();

        $pin->update([
            'is_used' => true,
            'used_at' => now(),
            'student_id' => $student->getKey(),
        ]);

        return [
            'student' => $student,
            'term' => $pin->term,
            'results' => $results,
            'report_card' => $reportCard,
        ];
    }

    protected function rankSubjectResults(int $schoolId, int $classId, int $termId, int $subjectId): void
    {
        $rows = Result::query()
            ->forSchool($schoolId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('subject_id', $subjectId)
            ->orderByDesc('total')
            ->get();

        $previousTotal = null;
        $position = 0;

        foreach ($rows as $index => $row) {
            $total = (float) $row->total;
            if ($previousTotal === null || $total < $previousTotal) {
                $position = $index + 1;
                $previousTotal = $total;
            }

            if ((int) $row->position !== $position) {
                $row->update(['position' => $position]);
            }
        }
    }
}
