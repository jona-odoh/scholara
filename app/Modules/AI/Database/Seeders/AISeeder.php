<?php

namespace App\Modules\AI\Database\Seeders;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Models\AnalyticsSnapshot;
use App\Modules\AI\Services\AIService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use Illuminate\Database\Seeder;

class AISeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $term = Term::query()->forSchool($school->id)->where('is_current', true)->first()
            ?? Term::query()->forSchool($school->id)->first();
        $students = Student::query()->forSchool($school->id)->where('status', 'active')->orderBy('id')->limit(10)->get();
        $admin = User::query()->forSchool($school->id)->first();

        // 1. Seed 10 insights (3 critical, 4 high, 3 medium)
        if (! AiInsight::query()->forSchool($school->id)->exists() && $students->isNotEmpty()) {
            $severities = [
                ['critical', 'at_risk_student', 0.92, 'Attendance dropped to 62% and term average is 36%.'],
                ['critical', 'at_risk_student', 0.90, 'Attendance dropped to 65% and term average is 38%.'],
                ['critical', 'fee_default_risk', 0.88, 'Balance exceeds ₦100,000 with no payment in 35 days.'],
                ['high', 'at_risk_student', 0.78, 'Attendance is 74% (below 80% threshold).'],
                ['high', 'performance_alert', 0.76, 'Term average fell to 44% across core subjects.'],
                ['high', 'attendance_drop', 0.75, 'Missed 4 school days in the past two weeks.'],
                ['high', 'at_risk_student', 0.75, 'Term average is 47% with weak Mathematics score.'],
                ['medium', 'fee_default_risk', 0.68, 'Outstanding balance above ₦50,000 with 1 prior overdue invoice.'],
                ['medium', 'intervention_suggestion', 0.65, 'Assign remedial English comprehension lesson before exams.'],
                ['medium', 'attendance_drop', 0.64, 'Late arrivals recorded 3 times this fortnight.'],
            ];

            foreach ($severities as $idx => [$severity, $type, $confidence, $reason]) {
                $student = $students[$idx % $students->count()];

                AiInsight::query()->forSchool($school->id)->create([
                    'school_id' => $school->id,
                    'type' => $type,
                    'related_type' => Student::class,
                    'related_id' => $student->id,
                    'title' => "AI Suggestion: ".ucwords(str_replace('_', ' ', $type))." — {$student->full_name}",
                    'description' => $reason,
                    'confidence_score' => $confidence,
                    'severity' => $severity,
                    'data' => [
                        'term_id' => $term?->id,
                        'student_name' => $student->full_name,
                        'admission_no' => $student->admission_no,
                        'reason' => $reason,
                    ],
                    'is_read' => $idx >= 7,
                    'is_actioned' => $idx === 9,
                    'action_taken' => $idx === 9 ? 'Parent contacted by class teacher.' : null,
                    'generated_at' => now()->subHours($idx * 6),
                ]);
            }
        }

        // 2. Seed 5 AI chat logs
        if (! AiChatLog::query()->forSchool($school->id)->exists() && $admin !== null) {
            $aiService = app(AIService::class);
            $questions = [
                'How many students do we have?',
                'How much fees are owed?',
                'What is attendance today?',
                'Who is the top student this term?',
                'Can you predict next year weather?',
            ];

            foreach ($questions as $q) {
                $aiService->askScholaraAI($q, $admin->id);
            }
        }

        // 3. Seed 30 days of analytics_snapshots
        if (! AnalyticsSnapshot::query()->forSchool($school->id)->exists()) {
            $studentCount = Student::query()->forSchool($school->id)->where('status', 'active')->count();

            for ($i = 29; $i >= 0; $i--) {
                $date = now()->subDays($i)->toDateString();
                $metrics = [
                    'total_students' => (float) $studentCount,
                    'revenue_today' => (float) ((($i % 5) + 1) * 2500000),
                    'attendance_rate' => round(84.0 + (($i * 3) % 12), 1),
                    'avg_score' => round(64.0 + (($i * 2) % 8), 2),
                    'outstanding_fees' => (float) max(0, 45000000 - ((29 - $i) * 500000)),
                ];

                foreach ($metrics as $key => $val) {
                    AnalyticsSnapshot::query()->forSchool($school->id)->create([
                        'school_id' => $school->id,
                        'date' => $date,
                        'metric_key' => $key,
                        'metric_value' => $val,
                        'metadata' => ['term_id' => $term?->id],
                    ]);
                }
            }
        }
    }
}
