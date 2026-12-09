<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Contracts\CommunicationInterface;
use App\Modules\Attendance\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

class NotificationService implements CommunicationInterface
{
    /**
     * Stub notification dispatcher: logs parent notifications to the
     * notifications_log table and Laravel log. Real Termii/SMS integration
     * will replace this implementation in Step 8 (Communication Module).
     */
    public function notifyParent(Student $student, string $message, string $channel = 'sms'): NotificationLog
    {
        $log = NotificationLog::query()->forSchool($student->school_id)->create([
            'school_id' => $student->school_id,
            'user_id' => $student->parent_id,
            'channel' => $channel,
            'message' => $message,
            'status' => 'sent',
        ]);

        Log::info('Scholara parent notification stub logged', [
            'school_id' => $student->school_id,
            'student_id' => $student->getKey(),
            'parent_id' => $student->parent_id,
            'channel' => $channel,
            'message' => $message,
            'notification_log_id' => $log->getKey(),
        ]);

        return $log;
    }
}
