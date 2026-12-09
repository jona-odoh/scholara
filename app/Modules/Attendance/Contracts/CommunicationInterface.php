<?php

namespace App\Modules\Attendance\Contracts;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\NotificationLog;

interface CommunicationInterface
{
    public function notifyParent(Student $student, string $message, string $channel = 'sms'): NotificationLog;
}
