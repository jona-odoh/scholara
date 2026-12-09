<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Contracts\CommunicationInterface;
use App\Modules\Attendance\Models\NotificationLog;
use App\Modules\Communication\Services\CommunicationService;

class NotificationService implements CommunicationInterface
{
    /**
     * Delegates parent notifications to the Communication module's CommunicationService.
     */
    public function notifyParent(Student $student, string $message, string $channel = 'sms'): NotificationLog
    {
        return app(CommunicationService::class)->notifyParent($student, $message, $channel);
    }
}
