<?php

namespace App\Modules\AI\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Models\AnalyticsSnapshot;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Exams\Models\Result;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Return KPI summary for the school dashboard (uses today's snapshots where available, else live calc).
     *
     * @return array{
     *     total_students: int,
     *     total_teachers: int,
     *     revenue_this_term_kobo: int,
     *     outstanding_fees_kobo: int,
     *     attendance_today: float,
     *     avg_score: float,
     *     at_risk_count: int
     * }
     */
    public function getDashboardStats(int $schoolId): array
    {
        $today = now()->toDateString();
        $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $snapshots = AnalyticsSnapshot::query()
            ->forSchool($schoolId)
            ->whereDate('date', $today)
            ->pluck('metric_value', 'metric_key');

        $totalStudents = $snapshots->has('total_students')
            ? (int) $snapshots->get('total_students')
            : Student::query()->forSchool($schoolId)->where('status', 'active')->count();

        $totalTeachers = User::query()
            ->forSchool($schoolId)
            ->whereHas('roles', fn ($q) => $q->where('name', 'teacher'))
            ->count();

        $revenueThisTermKobo = $termId
            ? (int) Payment::query()
                ->forSchool($schoolId)
                ->where('status', 'verified')
                ->whereHas('invoice', fn ($q) => $q->where('term_id', $termId))
                ->sum('amount_kobo')
            : (int) Payment::query()
                ->forSchool($schoolId)
                ->where('status', 'verified')
                ->sum('amount_kobo');

        $outstandingFeesKobo = $snapshots->has('outstanding_fees')
            ? (int) $snapshots->get('outstanding_fees')
            : (int) Invoice::query()
                ->forSchool($schoolId)
                ->where('status', '!=', 'cancelled')
                ->sum('balance_kobo');

        if ($snapshots->has('attendance_rate')) {
            $attendanceToday = round((float) $snapshots->get('attendance_rate'), 1);
        } else {
            $records = Attendance::query()->forSchool($schoolId)->whereDate('date', $today)->get();
            $total = $records->count();
            $attendanceToday = $total > 0
                ? round((($records->where('status', 'present')->count() + ($records->where('status', 'late')->count() * 0.5)) / $total) * 100, 1)
                : 0.0;
        }

        $avgScore = $snapshots->has('avg_score')
            ? round((float) $snapshots->get('avg_score'), 2)
            : ($termId ? round((float) (Result::query()->forSchool($schoolId)->where('term_id', $termId)->avg('total') ?? 0.0), 2) : 0.0);

        $atRiskCount = AiInsight::query()
            ->forSchool($schoolId)
            ->where('type', 'at_risk_student')
            ->where('is_actioned', false)
            ->whereIn('severity', ['high', 'critical'])
            ->count();

        return [
            'total_students' => $totalStudents,
            'total_teachers' => $totalTeachers,
            'revenue_this_term_kobo' => $revenueThisTermKobo,
            'outstanding_fees_kobo' => $outstandingFeesKobo,
            'attendance_today' => $attendanceToday,
            'avg_score' => $avgScore,
            'at_risk_count' => $atRiskCount,
        ];
    }

    /**
     * Monthly verified revenue trend (in Naira for chart display) over the last N months.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    public function getRevenueTrend(int $schoolId, int $months = 6): array
    {
        $labels = [];
        $values = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $sumKobo = (int) Payment::query()
                ->forSchool($schoolId)
                ->where('status', 'verified')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount_kobo');

            if ($sumKobo === 0) {
                $sumKobo = (int) AnalyticsSnapshot::query()
                    ->forSchool($schoolId)
                    ->where('metric_key', 'revenue_today')
                    ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('metric_value');
            }

            $labels[] = $monthStart->format('M Y');
            $values[] = round($sumKobo / 100, 2);
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Daily attendance percentage trend over the last N days.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    public function getAttendanceTrend(int $schoolId, int $days = 30): array
    {
        $startDate = now()->subDays($days - 1)->toDateString();

        $snapshots = AnalyticsSnapshot::query()
            ->forSchool($schoolId)
            ->where('metric_key', 'attendance_rate')
            ->whereDate('date', '>=', $startDate)
            ->orderBy('date')
            ->get()
            ->keyBy(fn (AnalyticsSnapshot $s): string => $s->date->toDateString());

        $labels = [];
        $values = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('M d');

            if ($snapshots->has($key)) {
                $values[] = round((float) $snapshots->get($key)->metric_value, 1);
            } else {
                $records = Attendance::query()->forSchool($schoolId)->whereDate('date', $key)->get();
                $total = $records->count();
                $values[] = $total > 0
                    ? round((($records->where('status', 'present')->count() + ($records->where('status', 'late')->count() * 0.5)) / $total) * 100, 1)
                    : 0.0;
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Average score per class for a given term.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    public function getPerformanceByClass(int $schoolId, ?int $termId = null): array
    {
        $resolvedTermId = $termId ?? Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');
        if ($resolvedTermId === null) {
            return ['labels' => [], 'values' => []];
        }

        $rows = Result::query()
            ->forSchool($schoolId)
            ->where('term_id', $resolvedTermId)
            ->selectRaw('class_id, AVG(total) as avg_total')
            ->groupBy('class_id')
            ->get();

        $classes = SchoolClass::query()
            ->forSchool($schoolId)
            ->whereIn('id', $rows->pluck('class_id')->all())
            ->get()
            ->keyBy('id');

        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            $class = $classes->get($row->class_id);
            $labels[] = $class ? $class->display_name : "Class #{$row->class_id}";
            $values[] = round((float) $row->avg_total, 2);
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Top N students by term average score.
     *
     * @return Collection<int, array{student_id: int, student_name: string, admission_no: string, class_name: string, average: float}>
     */
    public function getTopPerformers(int $schoolId, ?int $termId = null, int $limit = 10): Collection
    {
        $resolvedTermId = $termId ?? Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');
        if ($resolvedTermId === null) {
            return collect();
        }

        $rows = Result::query()
            ->forSchool($schoolId)
            ->where('term_id', $resolvedTermId)
            ->selectRaw('student_id, AVG(total) as avg_total')
            ->groupBy('student_id')
            ->orderByDesc('avg_total')
            ->limit($limit)
            ->get();

        $students = Student::query()
            ->forSchool($schoolId)
            ->with('schoolClass')
            ->whereIn('id', $rows->pluck('student_id')->all())
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($students): array {
            /** @var Student|null $student */
            $student = $students->get($row->student_id);

            return [
                'student_id' => (int) $row->student_id,
                'student_name' => $student?->full_name ?? "Student #{$row->student_id}",
                'admission_no' => $student?->admission_no ?? '—',
                'class_name' => $student?->schoolClass?->display_name ?? '—',
                'average' => round((float) $row->avg_total, 2),
            ];
        });
    }

    /**
     * Fee collection rate: (Total Paid Kobo / Total Net Invoiced Kobo) * 100.
     */
    public function getFeeCollectionRate(int $schoolId, ?int $termId = null): float
    {
        $resolvedTermId = $termId ?? Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');

        $invoices = Invoice::query()
            ->forSchool($schoolId)
            ->where('status', '!=', 'cancelled')
            ->when($resolvedTermId !== null, fn ($q) => $q->where('term_id', $resolvedTermId))
            ->get();

        $totalDueKobo = (int) $invoices->sum(fn (Invoice $inv): int => max(0, $inv->total_kobo - $inv->discount_kobo));
        if ($totalDueKobo <= 0) {
            return 0.0;
        }

        $totalPaidKobo = (int) $invoices->sum('paid_kobo');

        return round(($totalPaidKobo / $totalDueKobo) * 100, 2);
    }
}
