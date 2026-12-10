<?php

namespace App\Modules\Parity\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Exams\Models\Assessment;
use App\Modules\Parity\Models\ExamAttendance;
use App\Modules\Parity\Models\ExamSchedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExamOperationsService
{
    /**
     * Mark exam attendance in bulk for an exam & subject.
     *
     * @param  array<int, string>  $studentStatuses  [student_id => 'present'|'absent'|'late']
     */
    public function markAttendance(int $examId, int $subjectId, array $studentStatuses, ?int $markedBy = null): int
    {
        /** @var Assessment $exam */
        $exam = Assessment::query()->withoutSchoolScope()->findOrFail($examId);
        $schoolId = (int) $exam->school_id;
        $markerId = $markedBy ?? Auth::id();

        return DB::transaction(function () use ($schoolId, $examId, $subjectId, $studentStatuses, $markerId): int {
            $count = 0;
            foreach ($studentStatuses as $studentId => $status) {
                $normalized = in_array($status, ['present', 'absent', 'late'], true) ? $status : 'present';
                ExamAttendance::query()->forSchool($schoolId)->updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'exam_id' => $examId,
                        'student_id' => (int) $studentId,
                        'subject_id' => $subjectId,
                    ],
                    [
                        'status' => $normalized,
                        'marked_by' => $markerId,
                    ],
                );
                $count++;
            }

            return $count;
        });
    }

    /**
     * Generate deterministic seat numbers (Class + Roll) for all active students in an exam schedule.
     *
     * @return array<int, string> [student_id => seat_no]
     */
    public function generateSeatNumbers(int $scheduleId, ?int $sectionId = null): array
    {
        /** @var ExamSchedule $schedule */
        $schedule = ExamSchedule::query()->withoutSchoolScope()->with('schoolClass')->findOrFail($scheduleId);
        $schoolId = (int) $schedule->school_id;

        $students = Student::query()
            ->forSchool($schoolId)
            ->where('class_id', $schedule->class_id)
            ->when($sectionId !== null, fn ($q) => $q->where('section_id', $sectionId))
            ->where('status', 'active')
            ->orderBy('admission_no')
            ->get();

        $prefix = strtoupper($schedule->seat_prefix ?: ($schedule->schoolClass?->name ?? 'EXM'));
        $assignments = [];

        foreach ($students->values() as $idx => $student) {
            $assignments[$student->getKey()] = $prefix.'-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
        }

        $schedule->update(['seat_assignments' => $assignments]);

        return $assignments;
    }
}
