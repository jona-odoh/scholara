<?php

namespace App\Modules\Attendance\Jobs;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Contracts\CommunicationInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyParentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $studentId,
        public readonly string $status,
        public readonly string $date,
    ) {}

    public function handle(CommunicationInterface $communication): void
    {
        $student = Student::query()
            ->withoutSchoolScope()
            ->with(['school', 'parent'])
            ->find($this->studentId);

        if ($student === null) {
            return;
        }

        $schoolName = $student->school?->name ?? 'Scholara';
        $message = "Dear Parent, {$student->full_name} ({$student->admission_no}) was marked {$this->status} on {$this->date} at {$schoolName}.";

        $communication->notifyParent($student, $message, 'sms');
    }
}
