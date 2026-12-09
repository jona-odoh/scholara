<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Communication\Models\Message;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('portal::layouts.portal')]
#[Title('Messages')]
class MessagesPage extends Component
{
    public ?int $receiverId = null;

    public string $subject = '';

    public string $body = '';

    /** @var array<int, string> */
    public array $replyBodies = [];

    public function sendMessage(): void
    {
        $this->validate([
            'receiverId' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;

        $receiver = User::query()->forSchool($schoolId)->findOrFail($this->receiverId);

        Message::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'sender_id' => $user->getKey(),
            'receiver_id' => $receiver->getKey(),
            'subject' => $this->subject,
            'body' => $this->body,
            'is_read' => false,
        ]);

        $this->reset(['subject', 'body']);
        session()->flash('portal_success', 'Message sent successfully.');
    }

    public function sendReply(int $messageId, CommunicationService $communicationService): void
    {
        $replyText = trim((string) ($this->replyBodies[$messageId] ?? ''));
        if ($replyText === '') {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $original = Message::query()
            ->forSchool((int) $user->school_id)
            ->where(fn ($q) => $q->where('receiver_id', $user->getKey())->orWhere('sender_id', $user->getKey()))
            ->findOrFail($messageId);

        $communicationService->replyToMessage($original, $user, $replyText);
        $this->replyBodies[$messageId] = '';
        session()->flash('portal_success', 'Reply sent.');
    }

    public function render(PortalContextService $portalContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $schoolId = (int) $user->school_id;
        $child = $portalContext->getActiveChild($user);

        $messages = Message::query()
            ->forSchool($schoolId)
            ->with(['sender', 'receiver', 'replies.sender'])
            ->whereNull('parent_id')
            ->where(fn ($q) => $q->where('receiver_id', $user->getKey())->orWhere('sender_id', $user->getKey()))
            ->latest()
            ->get();

        $teacherIds = collect();
        if ($child !== null && $child->class_id !== null) {
            if ($child->schoolClass?->class_teacher_id) {
                $teacherIds->push($child->schoolClass->class_teacher_id);
            }
            $subjectTeacherIds = ClassSubject::query()
                ->forSchool($schoolId)
                ->where('class_id', $child->class_id)
                ->whereNotNull('teacher_id')
                ->pluck('teacher_id');
            $teacherIds = $teacherIds->merge($subjectTeacherIds)->unique();
        }

        $teachers = User::query()
            ->forSchool($schoolId)
            ->when($teacherIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $teacherIds->all()))
            ->whereKeyNot($user->getKey())
            ->orderBy('name')
            ->get();

        return view('portal::livewire.messages', [
            'messages' => $messages,
            'teachers' => $teachers,
            'user' => $user,
        ]);
    }
}
