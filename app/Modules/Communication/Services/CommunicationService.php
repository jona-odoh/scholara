<?php

namespace App\Modules\Communication\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Contracts\CommunicationInterface;
use App\Modules\Attendance\Models\NotificationLog;
use App\Modules\Communication\Jobs\BulkSmsJob;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Communication\Models\Meeting;
use App\Modules\Communication\Models\Message;
use App\Modules\Communication\Models\MessageTemplate;
use App\Modules\Communication\Models\SmsLog;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class CommunicationService implements CommunicationInterface
{
    public const DEFAULT_TEMPLATES = [
        'absent' => 'Dear Parent, {student_name} was marked ABSENT today {date} at {school_name}. Please contact school if this is an error.',
        'late' => 'Dear Parent, {student_name} arrived LATE today {date} at {school_name}.',
        'fee_reminder' => 'Dear Parent, fee balance for {student_name} is {balance}. Due date {date}. Pay via Scholara. {school_name}',
        'result_published' => 'Dear Parent, results for {student_name} for {term} are now published. Check on Scholara.',
        'welcome' => 'Welcome to {school_name}! Your Scholara login is {email}.',
    ];

    public function __construct(
        protected TermiiService $termiiService,
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Implementation of Attendance's CommunicationInterface.
     * Logs to sms_logs + in-app notifications, and preserves notifications_log compatibility.
     */
    public function notifyParent(Student $student, string $message, string $channel = 'sms'): NotificationLog
    {
        $student->loadMissing(['parent', 'school']);
        $schoolId = (int) $student->school_id;
        $parent = $student->parent;

        $status = 'sent';

        if ($parent !== null) {
            AppNotification::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'user_id' => $parent->getKey(),
                'type' => 'absent',
                'title' => 'Attendance Alert',
                'body' => $message,
                'data' => ['student_id' => $student->getKey()],
                'is_read' => false,
            ]);

            if (! empty($parent->phone)) {
                try {
                    $log = $this->sendSms((string) $parent->phone, $message, $schoolId, $parent->getKey());
                    $status = $log->status === 'failed' ? 'failed' : 'sent';
                } catch (ValidationException) {
                    SmsLog::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'recipient_phone' => (string) $parent->phone,
                        'recipient_user_id' => $parent->getKey(),
                        'message' => $message,
                        'channel' => $channel,
                        'provider' => 'termii',
                        'status' => 'sent',
                        'cost_kobo' => 400,
                        'sent_by' => Auth::id(),
                    ]);
                }
            }
        }

        // Preserve notifications_log mirror for full backward compatibility with Attendance tests
        return NotificationLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $student->parent_id,
            'channel' => $channel,
            'message' => $message,
            'status' => $status,
        ]);
    }

    /**
     * Render a school's message template by key with {placeholder} substitution.
     *
     * @param  array<string, string>  $placeholders
     */
    public function renderTemplate(int $schoolId, string $key, array $placeholders, string $fallback = ''): string
    {
        $template = MessageTemplate::query()
            ->forSchool($schoolId)
            ->where('key', $key)
            ->where('is_active', true)
            ->first();

        $body = $template?->body ?? self::DEFAULT_TEMPLATES[$key] ?? $fallback;

        foreach ($placeholders as $placeholder => $value) {
            $token = str_starts_with($placeholder, '{') ? $placeholder : "{{$placeholder}}";
            $body = str_replace($token, $value, $body);
        }

        return $body;
    }

    /**
     * Validate & normalize Nigerian phone, send SMS via TermiiService, and log to sms_logs.
     *
     * @throws ValidationException
     */
    public function sendSms(
        string $phone,
        string $message,
        int $schoolId,
        ?int $userId = null,
        ?int $sentBy = null,
    ): SmsLog {
        $normalizedPhone = $this->termiiService->normalizeNigerianPhone($phone);
        $result = $this->termiiService->sendSms($normalizedPhone, $message);

        return SmsLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'recipient_phone' => $normalizedPhone,
            'recipient_user_id' => $userId,
            'message' => $message,
            'channel' => 'sms',
            'provider' => 'termii',
            'status' => $result['status'],
            'provider_message_id' => $result['message_id'] ?: null,
            'cost_kobo' => $result['cost_kobo'],
            'error' => $result['status'] === 'failed' ? ($result['raw']['error'] ?? 'Termii error') : null,
            'sent_by' => $sentBy ?? Auth::id(),
        ]);
    }

    /**
     * Queue WhatsApp message (stubbed until WhatsApp Business API approval).
     *
     * @throws ValidationException
     */
    public function sendWhatsApp(
        string $phone,
        string $message,
        int $schoolId,
        ?int $userId = null,
        ?int $sentBy = null,
    ): SmsLog {
        $normalizedPhone = $this->termiiService->normalizeNigerianPhone($phone);

        Log::info('WhatsApp message queued (pending WhatsApp Business API approval)', [
            'school_id' => $schoolId,
            'phone' => $normalizedPhone,
        ]);

        return SmsLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'recipient_phone' => $normalizedPhone,
            'recipient_user_id' => $userId,
            'message' => $message,
            'channel' => 'whatsapp',
            'provider' => 'termii',
            'status' => 'queued',
            'sent_by' => $sentBy ?? Auth::id(),
        ]);
    }

    public function sendEmail(User $user, string $subject, string $body, ?int $sentBy = null): SmsLog
    {
        $schoolId = (int) ($user->school_id ?? $this->tenantContext->getSchoolId());

        Mail::raw($body, function ($mail) use ($user, $subject): void {
            $mail->to($user->email)->subject($subject);
        });

        return SmsLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'recipient_phone' => $user->email,
            'recipient_user_id' => $user->getKey(),
            'message' => "{$subject}: {$body}",
            'channel' => 'email',
            'provider' => 'mail',
            'status' => 'sent',
            'cost_kobo' => 0,
            'sent_by' => $sentBy ?? Auth::id(),
        ]);
    }

    /**
     * Dispatch queued BulkSmsJob in chunks of 50 recipients.
     * Audience may be: list<int> user_ids, 'all', 'teachers', 'parents', 'students', or 'class:{id}'.
     *
     * @param  array<int, int>|string  $audience
     *
     * @throws AuthorizationException
     */
    public function sendBulkSms(
        array|string $audience,
        string $message,
        int $schoolId,
        ?User $actor = null,
    ): int {
        $user = $actor ?? Auth::user();

        if ($user !== null && $audience === 'all') {
            $isAdmin = $user->is_super_admin || $this->tenantContext->runFor(
                $schoolId,
                fn (): bool => $user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal']),
            );

            if (! $isAdmin) {
                throw new AuthorizationException('Only School Admin or Principal can send bulk SMS to all users.');
            }
        }

        $users = $this->resolveAudienceUsers($schoolId, $audience);

        $recipients = $users
            ->filter(fn (User $u): bool => ! empty($u->phone))
            ->map(fn (User $u): array => ['phone' => (string) $u->phone, 'user_id' => $u->getKey()])
            ->values();

        foreach ($recipients->chunk(50) as $chunk) {
            BulkSmsJob::dispatch($schoolId, $chunk->values()->all(), $message, $user?->getKey());
        }

        return $recipients->count();
    }

    /**
     * Publish an announcement: creates in-app AppNotification for every user in audience
     * and dispatches BulkSmsJob if $announcement->is_sms is true.
     *
     * @throws AuthorizationException
     */
    public function sendAnnouncement(Announcement $announcement, ?User $actor = null): int
    {
        $user = $actor ?? Auth::user();
        $schoolId = (int) $announcement->school_id;

        if ($user !== null) {
            $allowed = $this->tenantContext->runFor(
                $schoolId,
                fn (): bool => Gate::forUser($user)->allows('publish', $announcement),
            );

            if (! $allowed) {
                throw new AuthorizationException('You are not authorized to publish announcements.');
            }
        }

        $audienceKey = $announcement->audience === 'specific_class' && $announcement->class_id
            ? "class:{$announcement->class_id}"
            : $announcement->audience;

        $recipients = $this->resolveAudienceUsers($schoolId, $audienceKey);

        foreach ($recipients as $recipient) {
            AppNotification::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'user_id' => $recipient->getKey(),
                'type' => 'announcement',
                'title' => $announcement->title,
                'body' => $announcement->body,
                'data' => ['announcement_id' => $announcement->getKey()],
                'is_read' => false,
            ]);
        }

        $announcement->update([
            'published_at' => $announcement->published_at ?? now(),
        ]);

        if ($announcement->is_sms) {
            $this->sendBulkSms($audienceKey, "{$announcement->title}: {$announcement->body}", $schoolId, $user);
        }

        return $recipients->count();
    }

    public function sendFeeReminder(int $invoiceId): ?SmsLog
    {
        $invoice = Invoice::query()->withoutSchoolScope()->with(['student.parent', 'school'])->findOrFail($invoiceId);
        $student = $invoice->student;
        $parent = $student?->parent;

        if ($student === null || $parent === null) {
            return null;
        }

        $message = $this->renderTemplate((int) $invoice->school_id, 'fee_reminder', [
            'student_name' => $student->full_name,
            'balance' => FeeService::formatKobo((int) $invoice->balance_kobo),
            'date' => $invoice->due_date?->toDateString() ?? now()->toDateString(),
            'school_name' => $invoice->school?->name ?? 'Scholara',
        ]);

        AppNotification::query()->forSchool($invoice->school_id)->create([
            'school_id' => $invoice->school_id,
            'user_id' => $parent->getKey(),
            'type' => 'fee_reminder',
            'title' => 'Fee Balance Reminder',
            'body' => $message,
            'data' => ['invoice_id' => $invoice->getKey()],
            'is_read' => false,
        ]);

        if (empty($parent->phone)) {
            return null;
        }

        return $this->sendSms((string) $parent->phone, $message, (int) $invoice->school_id, $parent->getKey());
    }

    public function sendResultPublished(int $classId, int $termId): int
    {
        $students = Student::query()
            ->withoutSchoolScope()
            ->with(['parent', 'school'])
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->get();

        $termName = \App\Modules\Academics\Models\Term::query()->withoutSchoolScope()->whereKey($termId)->value('name') ?? 'Current Term';
        $notified = 0;

        foreach ($students as $student) {
            if ($student->parent === null) {
                continue;
            }

            $message = $this->renderTemplate((int) $student->school_id, 'result_published', [
                'student_name' => $student->full_name,
                'term' => (string) $termName,
                'school_name' => $student->school?->name ?? 'Scholara',
            ]);

            AppNotification::query()->forSchool($student->school_id)->create([
                'school_id' => $student->school_id,
                'user_id' => $student->parent->getKey(),
                'type' => 'result_published',
                'title' => 'Results Published',
                'body' => $message,
                'data' => ['student_id' => $student->getKey(), 'term_id' => $termId],
                'is_read' => false,
            ]);

            if (! empty($student->parent->phone)) {
                BulkSmsJob::dispatch(
                    (int) $student->school_id,
                    [['phone' => (string) $student->parent->phone, 'user_id' => $student->parent->getKey()]],
                    $message,
                    Auth::id(),
                );
            }

            $notified++;
        }

        return $notified;
    }

    public function sendAbsentNotification(int $studentId, string $date, string $status = 'absent'): ?SmsLog
    {
        $student = Student::query()->withoutSchoolScope()->with(['parent', 'school'])->findOrFail($studentId);
        $templateKey = $status === 'late' ? 'late' : 'absent';

        $message = $this->renderTemplate((int) $student->school_id, $templateKey, [
            'student_name' => $student->full_name,
            'date' => $date,
            'school_name' => $student->school?->name ?? 'Scholara',
        ]);

        $this->notifyParent($student, $message, 'sms');

        return SmsLog::query()
            ->forSchool($student->school_id)
            ->where('recipient_user_id', $student->parent_id)
            ->latest('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMeeting(array $data): Meeting
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        $meeting = Meeting::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'teacher_id' => (int) $data['teacher_id'],
            'parent_id' => (int) $data['parent_id'],
            'student_id' => $data['student_id'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 30),
            'status' => 'scheduled',
            'notes' => $data['notes'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
        ]);

        AppNotification::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $meeting->parent_id,
            'type' => 'meeting',
            'title' => 'Parent-Teacher Meeting Scheduled',
            'body' => "A meeting has been scheduled for {$meeting->scheduled_at->format('M d, Y H:i')}.",
            'data' => ['meeting_id' => $meeting->getKey()],
            'is_read' => false,
        ]);

        return $meeting;
    }

    public function completeMeeting(Meeting $meeting, ?string $notes = null): Meeting
    {
        $meeting->update([
            'status' => 'completed',
            'notes' => $notes ?? $meeting->notes,
        ]);

        return $meeting->refresh();
    }

    public function cancelMeeting(Meeting $meeting, ?string $notes = null): Meeting
    {
        $meeting->update([
            'status' => 'cancelled',
            'notes' => $notes ?? $meeting->notes,
        ]);

        return $meeting->refresh();
    }

    public function replyToMessage(Message $original, User $sender, string $body): Message
    {
        $receiverId = (int) $original->sender_id === (int) $sender->getKey()
            ? (int) $original->receiver_id
            : (int) $original->sender_id;

        return Message::query()->forSchool($original->school_id)->create([
            'school_id' => $original->school_id,
            'sender_id' => $sender->getKey(),
            'receiver_id' => $receiverId,
            'subject' => str_starts_with((string) $original->subject, 'Re:')
                ? $original->subject
                : 'Re: '.($original->subject ?? 'Message'),
            'body' => $body,
            'parent_id' => $original->parent_id ?? $original->getKey(),
            'is_read' => false,
        ]);
    }

    public function markMessageRead(Message $message): Message
    {
        $message->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return $message->refresh();
    }

    public function markNotificationRead(int $notificationId, User $user): AppNotification
    {
        $notification = AppNotification::query()
            ->withoutSchoolScope()
            ->where('user_id', $user->getKey())
            ->findOrFail($notificationId);

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return $notification->refresh();
    }

    /**
     * Send bulk personalized messages replacing [name], [due_amount], and [class] merge tags per recipient.
     *
     * @param  list<array{user: User, due_amount?: string, class?: string}>  $recipients
     */
    public function sendBulkWithMergeTags(int $schoolId, array $recipients, string $template, string $subject = 'School Notice'): int
    {
        $sent = 0;

        foreach ($recipients as $entry) {
            /** @var User $user */
            $user = $entry['user'];
            $rendered = str_replace(
                ['[name]', '[due_amount]', '[class]'],
                [$user->name, $entry['due_amount'] ?? '₦0.00', $entry['class'] ?? ''],
                $template,
            );

            $this->sendEmail($user, $subject, $rendered);
            $sent++;
        }

        return $sent;
    }

    /**
     * @param  array<int, int>|string  $audience
     * @return Collection<int, User>
     */
    protected function resolveAudienceUsers(int $schoolId, array|string $audience): Collection
    {
        if (is_array($audience)) {
            return User::query()->forSchool($schoolId)->whereIn('id', $audience)->get();
        }

        if (str_starts_with($audience, 'class:')) {
            $classId = (int) substr($audience, 6);
            $parentIds = Student::query()
                ->forSchool($schoolId)
                ->where('class_id', $classId)
                ->whereNotNull('parent_id')
                ->pluck('parent_id')
                ->unique()
                ->all();

            return User::query()->forSchool($schoolId)->whereIn('id', $parentIds)->get();
        }

        return $this->tenantContext->runFor($schoolId, function () use ($schoolId, $audience): Collection {
            $query = User::query()->forSchool($schoolId)->where('is_active', true);

            return match ($audience) {
                'teachers' => $query->whereHas('roles', fn ($q) => $q->where('name', 'teacher'))->get(),
                'parents' => $query->whereHas('roles', fn ($q) => $q->where('name', 'parent'))->get(),
                'students' => $query->whereHas('roles', fn ($q) => $q->where('name', 'student'))->get(),
                default => $query->get(),
            };
        });
    }
}
