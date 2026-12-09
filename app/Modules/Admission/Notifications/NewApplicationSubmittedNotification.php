<?php

namespace App\Modules\Admission\Notifications;

use App\Modules\Admission\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewApplicationSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Application $application,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Admission Application: {$this->application->full_name}")
            ->line("A new admission application ({$this->application->reference_code}) has been submitted.")
            ->line("Applicant: {$this->application->full_name}")
            ->line("Class Applying For: {$this->application->class_applying_for}")
            ->line("Guardian: {$this->application->guardian_name} ({$this->application->guardian_phone})");
    }
}
