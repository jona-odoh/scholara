<?php

namespace App\Modules\AI\Services;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Contracts\LLMProviderInterface;
use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Models\AnalyticsSnapshot;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\Exams\Models\Result;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\FeeService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class AIService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AttendanceService $attendanceService,
        protected LLMProviderInterface $llmProvider,
    ) {}

    /**
     * Rule-based at-risk student detection. Never auto-applies actions — creates labeled AI Suggestions.
     *
     * Rules:
     * - attendance < 70% AND average < 40 => critical (confidence 0.90)
     * - attendance < 80% OR average < 50 => high (confidence 0.75)
     * - fee balance > ₦50,000 (5000000 kobo) AND attendance < 85% => medium (confidence 0.65)
     *
     * @return Collection<int, AiInsight>
     */
    public function detectAtRiskStudents(int $schoolId, int $termId): Collection
    {
        $students = Student::query()
            ->forSchool($schoolId)
            ->where('status', 'active')
            ->get();

        $created = new Collection;

        foreach ($students as $student) {
            $attendancePct = $this->attendanceService->getAttendancePercentage((int) $student->getKey(), $termId);

            $results = Result::query()
                ->forSchool($schoolId)
                ->where('student_id', $student->getKey())
                ->where('term_id', $termId)
                ->get();

            $hasResults = $results->isNotEmpty();
            $average = $hasResults ? round((float) $results->avg('total'), 2) : null;

            $feeBalanceKobo = (int) Invoice::query()
                ->forSchool($schoolId)
                ->where('student_id', $student->getKey())
                ->where('status', '!=', 'cancelled')
                ->sum('balance_kobo');

            $severity = null;
            $confidence = null;
            $reasons = [];

            if ($attendancePct < 70.0 && $average !== null && $average < 40.0) {
                $severity = 'critical';
                $confidence = 0.90;
                $reasons[] = "Attendance is critically low ({$attendancePct}%) and term average is {$average}% (< 40%).";
            } elseif ($attendancePct < 80.0 || ($average !== null && $average < 50.0)) {
                $severity = 'high';
                $confidence = 0.75;
                if ($attendancePct < 80.0) {
                    $reasons[] = "Attendance is below 80% ({$attendancePct}%).";
                }
                if ($average !== null && $average < 50.0) {
                    $reasons[] = "Term average is below 50% ({$average}%).";
                }
            } elseif ($feeBalanceKobo > 5000000 && $attendancePct < 85.0) {
                $severity = 'medium';
                $confidence = 0.65;
                $reasons[] = 'Outstanding fee balance ('.FeeService::formatKobo($feeBalanceKobo).") combined with dropping attendance ({$attendancePct}%).";
            }

            if ($severity === null) {
                continue;
            }

            // Prevent duplicate unactioned insight for same student + term + type
            $alreadyExists = AiInsight::query()
                ->forSchool($schoolId)
                ->where('type', 'at_risk_student')
                ->where('related_type', Student::class)
                ->where('related_id', $student->getKey())
                ->where('is_actioned', false)
                ->get()
                ->contains(fn (AiInsight $i): bool => (int) ($i->data['term_id'] ?? 0) === $termId);

            if ($alreadyExists) {
                continue;
            }

            $insight = AiInsight::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'type' => 'at_risk_student',
                'related_type' => Student::class,
                'related_id' => $student->getKey(),
                'title' => "AI Suggestion: At-Risk Alert for {$student->full_name}",
                'description' => implode(' ', $reasons).' Review and approve intervention before contacting parent.',
                'confidence_score' => $confidence,
                'severity' => $severity,
                'data' => [
                    'term_id' => $termId,
                    'student_name' => $student->full_name,
                    'admission_no' => $student->admission_no,
                    'attendance_percentage' => $attendancePct,
                    'average_score' => $average,
                    'fee_balance_kobo' => $feeBalanceKobo,
                    'reasons' => $reasons,
                ],
                'is_read' => false,
                'is_actioned' => false,
                'generated_at' => now(),
            ]);

            $created->push($insight);
        }

        return $created;
    }

    /**
     * Rule-based fee default risk prediction for an invoice.
     *
     * @return array{risk: string, score: float, reason: string, evidence: array<string, mixed>}
     */
    public function predictFeeDefault(int $invoiceId): array
    {
        /** @var Invoice $invoice */
        $invoice = Invoice::query()->withoutSchoolScope()->with('student')->findOrFail($invoiceId);
        $schoolId = (int) $invoice->school_id;
        $student = $invoice->student;

        $overdueHistoryCount = Invoice::query()
            ->forSchool($schoolId)
            ->where('student_id', $invoice->student_id)
            ->where(function ($q): void {
                $q->where('status', 'overdue')
                    ->orWhere(function ($sub): void {
                        $sub->where('balance_kobo', '>', 0)
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->count();

        $lastPayment = Payment::query()
            ->forSchool($schoolId)
            ->where('invoice_id', $invoice->getKey())
            ->where('status', 'verified')
            ->latest('paid_at')
            ->first();

        $noPaymentIn30Days = $lastPayment === null
            ? $invoice->created_at !== null && $invoice->created_at->lt(now()->subDays(30))
            : $lastPayment->paid_at->lt(now()->subDays(30));

        if ($overdueHistoryCount >= 2 || ($invoice->balance_kobo > 10000000 && $noPaymentIn30Days)) {
            $reason = $overdueHistoryCount >= 2
                ? "AI Suggestion: High default risk — {$overdueHistoryCount} overdue/late invoices on record."
                : 'AI Suggestion: High default risk — balance exceeds ₦100,000.00 with no payment in 30+ days.';

            return [
                'risk' => 'high',
                'score' => 0.85,
                'reason' => $reason,
                'evidence' => [
                    'invoice_no' => $invoice->invoice_no,
                    'student_name' => $student?->full_name,
                    'balance_kobo' => $invoice->balance_kobo,
                    'overdue_history_count' => $overdueHistoryCount,
                    'no_payment_in_30_days' => $noPaymentIn30Days,
                ],
            ];
        }

        if ($invoice->balance_kobo > 5000000 || $overdueHistoryCount === 1) {
            return [
                'risk' => 'medium',
                'score' => 0.55,
                'reason' => 'AI Suggestion: Moderate default risk — outstanding balance warrants a gentle reminder.',
                'evidence' => [
                    'invoice_no' => $invoice->invoice_no,
                    'balance_kobo' => $invoice->balance_kobo,
                    'overdue_history_count' => $overdueHistoryCount,
                ],
            ];
        }

        return [
            'risk' => 'low',
            'score' => 0.15,
            'reason' => 'AI Suggestion: Low default risk — payment profile is healthy.',
            'evidence' => [
                'invoice_no' => $invoice->invoice_no,
                'balance_kobo' => $invoice->balance_kobo,
                'overdue_history_count' => $overdueHistoryCount,
            ],
        ];
    }

    /**
     * Template-based deterministic teacher remark (never hallucinates scores).
     *
     * @return array{remark: string, average: float, attendance_percentage: float, weakest_subjects: list<string>}
     */
    public function generateTeacherRemark(int $studentId, int $termId): array
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        $results = Result::query()
            ->forSchool($schoolId)
            ->with('subject')
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->orderBy('total')
            ->get();

        $average = $results->isNotEmpty() ? round((float) $results->avg('total'), 2) : 0.0;
        $attendancePct = $this->attendanceService->getAttendancePercentage($studentId, $termId);

        $weakestSubjects = $results
            ->take(2)
            ->map(fn (Result $r): string => (string) ($r->subject?->name ?? 'General Studies'))
            ->values()
            ->all();

        $weakestOne = $weakestSubjects[0] ?? 'core subjects';
        $weakestTwo = count($weakestSubjects) >= 2
            ? implode(' and ', $weakestSubjects)
            : $weakestOne;

        if ($average >= 70.0) {
            $remark = 'Excellent performance, keep it up.';
        } elseif ($average >= 60.0) {
            $remark = "Very good, can improve in {$weakestOne}.";
        } elseif ($average >= 50.0) {
            $remark = "Good, needs more effort in {$weakestOne}.";
        } else {
            $remark = "Needs support in {$weakestTwo}. Attendance is {$attendancePct}%.";
        }

        return [
            'remark' => $remark,
            'average' => $average,
            'attendance_percentage' => $attendancePct,
            'weakest_subjects' => $weakestSubjects,
        ];
    }

    /**
     * Suggest actionable interventions for an at-risk student (never auto-executes).
     *
     * @return array{is_at_risk: bool, risk_level: string, weakest_subject: ?string, suggested_lesson: ?array{id: int, title: string}, suggestions: list<string>}
     */
    public function suggestIntervention(int $studentId, ?int $termId = null): array
    {
        /** @var Student $student */
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $schoolId = (int) $student->school_id;

        $resolvedTermId = $termId ?? Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $weakestResult = $resolvedTermId
            ? Result::query()
                ->forSchool($schoolId)
                ->with('subject')
                ->where('student_id', $studentId)
                ->where('term_id', $resolvedTermId)
                ->orderBy('total')
                ->first()
            : null;

        $weakestSubjectName = $weakestResult?->subject?->name;
        $suggestedLesson = null;

        if ($weakestResult !== null && $student->class_id !== null) {
            $lesson = Lesson::query()
                ->forSchool($schoolId)
                ->where('class_id', $student->class_id)
                ->where('subject_id', $weakestResult->subject_id)
                ->where('is_published', true)
                ->orderBy('order')
                ->first();

            if ($lesson !== null) {
                $suggestedLesson = [
                    'id' => (int) $lesson->getKey(),
                    'title' => (string) $lesson->title,
                ];
            }
        }

        $latestInsight = AiInsight::query()
            ->forSchool($schoolId)
            ->where('type', 'at_risk_student')
            ->where('related_type', Student::class)
            ->where('related_id', $studentId)
            ->where('is_actioned', false)
            ->latest('generated_at')
            ->first();

        $isAtRisk = $latestInsight !== null;
        $riskLevel = $latestInsight?->severity ?? 'low';

        $suggestions = [];
        if ($isAtRisk) {
            $suggestions[] = "AI Suggestion: Schedule parent meeting for {$student->full_name}.";
            $suggestions[] = $weakestSubjectName
                ? "AI Suggestion: Assign remedial lesson in {$weakestSubjectName}."
                : 'AI Suggestion: Assign remedial revision lessons.';
            $suggestions[] = 'AI Suggestion: Send SMS check-in to parent via Communication module.';
        }

        return [
            'is_at_risk' => $isAtRisk,
            'risk_level' => $riskLevel,
            'weakest_subject' => $weakestSubjectName,
            'suggested_lesson' => $suggestedLesson,
            'suggestions' => $suggestions,
        ];
    }

    /**
     * Deterministic intent router for Scholara AI Chat — strictly grounded in DB queries, zero hallucination.
     */
    public function askScholaraAI(string $question, int $userId): AiChatLog
    {
        /** @var User $user */
        $user = User::query()->withoutSchoolScope()->findOrFail($userId);
        $schoolId = (int) ($user->school_id ?? $this->tenantContext->getSchoolId());
        $normalized = strtolower(trim($question));

        $context = ['sources' => []];
        $deterministicAnswer = null;

        if (str_contains($normalized, 'how many students') || str_contains($normalized, 'student count') || str_contains($normalized, 'total students')) {
            $count = Student::query()->forSchool($schoolId)->where('status', 'active')->count();
            $deterministicAnswer = "There are currently {$count} active student(s) enrolled in your school.";
            $context = ['intent' => 'student_count', 'sources' => ['students'], 'count' => $count];
        } elseif (str_contains($normalized, 'fees') || str_contains($normalized, 'owed') || str_contains($normalized, 'outstanding') || str_contains($normalized, 'debt')) {
            $owedKobo = (int) Invoice::query()
                ->forSchool($schoolId)
                ->where('status', '!=', 'cancelled')
                ->sum('balance_kobo');
            $formatted = FeeService::formatKobo($owedKobo);
            $deterministicAnswer = "Total outstanding fees owed across all active invoices is {$formatted}.";
            $context = ['intent' => 'fees_owed', 'sources' => ['invoices'], 'outstanding_kobo' => $owedKobo];
        } elseif (str_contains($normalized, 'attendance today') || str_contains($normalized, "today's attendance")) {
            $today = now()->toDateString();
            $records = Attendance::query()->forSchool($schoolId)->whereDate('date', $today)->get();
            $total = $records->count();
            if ($total === 0) {
                $deterministicAnswer = 'No attendance records have been marked for today yet.';
                $rate = 0.0;
            } else {
                $present = $records->where('status', 'present')->count();
                $late = $records->where('status', 'late')->count();
                $rate = round((($present + ($late * 0.5)) / $total) * 100, 1);
                $deterministicAnswer = "Today's attendance rate is {$rate}% ({$present} present, {$late} late out of {$total} marked).";
            }
            $context = ['intent' => 'attendance_today', 'sources' => ['attendances'], 'attendance_rate' => $rate, 'total_marked' => $total];
        } elseif (str_contains($normalized, 'top student') || str_contains($normalized, 'top performer') || str_contains($normalized, 'best student')) {
            $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');
            $top = $termId
                ? Result::query()
                    ->forSchool($schoolId)
                    ->where('term_id', $termId)
                    ->selectRaw('student_id, AVG(total) as avg_score')
                    ->groupBy('student_id')
                    ->orderByDesc('avg_score')
                    ->first()
                : null;

            if ($top === null) {
                $deterministicAnswer = 'No term results are available yet to determine the top student.';
                $context = ['intent' => 'top_student', 'sources' => ['results']];
            } else {
                $student = Student::query()->forSchool($schoolId)->find($top->student_id);
                $avg = round((float) $top->avg_score, 2);
                $name = $student?->full_name ?? "Student #{$top->student_id}";
                $deterministicAnswer = "The current top performer is {$name} with an average score of {$avg}%.";
                $context = ['intent' => 'top_student', 'sources' => ['results', 'students'], 'student_id' => $top->student_id, 'average' => $avg];
            }
        } else {
            $deterministicAnswer = 'I can help with student count, fees owed, attendance today, and top performers. Try asking: "How many students do we have?" or "How much fees are owed?"';
            $context = ['intent' => 'unknown', 'sources' => []];
        }

        $completion = $this->llmProvider->complete($question, [
            'deterministic_answer' => $deterministicAnswer,
            'school_id' => $schoolId,
        ]);

        return AiChatLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $userId,
            'question' => trim($question),
            'answer' => $completion['answer'],
            'context' => $context,
            'tokens_used' => $completion['tokens_used'],
            'created_at' => now(),
        ]);
    }

    /**
     * Compute and upsert today's daily KPI snapshots into analytics_snapshots.
     *
     * @return array<string, float>
     */
    public function generateDailySnapshot(int $schoolId, ?CarbonInterface $date = null): array
    {
        $targetDate = ($date ?? now())->toDateString();
        $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $totalStudents = (float) Student::query()->forSchool($schoolId)->where('status', 'active')->count();

        $revenueTodayKobo = (float) Payment::query()
            ->forSchool($schoolId)
            ->where('status', 'verified')
            ->whereDate('paid_at', $targetDate)
            ->sum('amount_kobo');

        $attendanceRecords = Attendance::query()->forSchool($schoolId)->whereDate('date', $targetDate)->get();
        $attendanceTotal = $attendanceRecords->count();
        $attendanceRate = $attendanceTotal > 0
            ? round((($attendanceRecords->where('status', 'present')->count() + ($attendanceRecords->where('status', 'late')->count() * 0.5)) / $attendanceTotal) * 100, 2)
            : 0.0;

        $avgScore = $termId
            ? round((float) (Result::query()->forSchool($schoolId)->where('term_id', $termId)->avg('total') ?? 0.0), 2)
            : 0.0;

        $outstandingFeesKobo = (float) Invoice::query()
            ->forSchool($schoolId)
            ->where('status', '!=', 'cancelled')
            ->sum('balance_kobo');

        $metrics = [
            'total_students' => $totalStudents,
            'revenue_today' => $revenueTodayKobo,
            'attendance_rate' => $attendanceRate,
            'avg_score' => $avgScore,
            'outstanding_fees' => $outstandingFeesKobo,
        ];

        foreach ($metrics as $key => $value) {
            $existing = AnalyticsSnapshot::query()
                ->forSchool($schoolId)
                ->whereDate('date', $targetDate)
                ->where('metric_key', $key)
                ->first();

            if ($existing !== null) {
                $existing->update([
                    'metric_value' => $value,
                    'metadata' => ['term_id' => $termId],
                ]);
            } else {
                AnalyticsSnapshot::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'date' => $targetDate,
                    'metric_key' => $key,
                    'metric_value' => $value,
                    'metadata' => ['term_id' => $termId],
                ]);
            }
        }

        return $metrics;
    }

    public function markInsightActioned(AiInsight $insight, string $actionTaken): AiInsight
    {
        $insight->update([
            'is_read' => true,
            'is_actioned' => true,
            'action_taken' => trim($actionTaken),
        ]);

        return $insight->refresh();
    }

    public function dismissInsight(AiInsight $insight): AiInsight
    {
        $insight->update([
            'is_read' => true,
            'is_actioned' => true,
            'action_taken' => 'Dismissed by administrator',
        ]);

        return $insight->refresh();
    }
}
