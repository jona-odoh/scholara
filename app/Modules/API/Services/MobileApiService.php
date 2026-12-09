<?php

namespace App\Modules\API\Services;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Services\AIService;
use App\Modules\Communication\Models\Message;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Portal\Services\PortalContextService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MobileApiService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PortalContextService $portalContext,
        protected CommunicationService $communicationService,
        protected AIService $aiService,
    ) {}

    /**
     * Authenticate user and issue Sanctum token scoped with role ability (parent/student/teacher/admin).
     *
     * @return array{token: string, role: string, abilities: list<string>, user: array<string, mixed>, children: Collection<int, Student>}
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, string $deviceName = 'mobile'): array
    {
        /** @var User|null $user */
        $user = User::query()->withoutSchoolScope()->where('email', strtolower(trim($email)))->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive.'],
            ]);
        }

        if ($user->school_id !== null) {
            $this->tenantContext->setSchoolId((int) $user->school_id);
        }

        $role = $this->resolvePrimaryRole($user);
        $abilities = [$role];

        $token = $user->createToken($deviceName, $abilities)->plainTextToken;

        $children = $role === 'parent'
            ? $this->portalContext->getAccessibleChildren($user)
            : new Collection;

        return [
            'token' => $token,
            'role' => $role,
            'abilities' => $abilities,
            'user' => [
                'id' => (int) $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'school_id' => $user->school_id !== null ? (int) $user->school_id : null,
                'role' => $role,
            ],
            'children' => $children,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    public function forgotPassword(string $email): void
    {
        /** @var User|null $user */
        $user = User::query()->withoutSchoolScope()->where('email', strtolower(trim($email)))->first();

        if ($user === null || $user->school_id === null) {
            return;
        }

        $this->communicationService->sendEmail(
            user: $user,
            subject: 'Scholara Password Reset Request',
            body: 'We received a password reset request for your Scholara Mobile account. Please contact your school administrator or use the portal reset link.',
            schoolId: (int) $user->school_id,
        );
    }

    /**
     * Authorize invoice access for parent/student and return invoice with relations.
     *
     * @throws AuthorizationException
     */
    public function getAuthorizedInvoice(User $user, int $invoiceId): Invoice
    {
        $schoolId = (int) $user->school_id;
        /** @var Invoice $invoice */
        $invoice = Invoice::query()
            ->forSchool($schoolId)
            ->with(['items', 'payments.receipt', 'student', 'term'])
            ->findOrFail($invoiceId);

        $this->portalContext->assertCanAccessStudent($user, (int) $invoice->student_id);

        return $invoice;
    }

    /**
     * Initialize Paystack fee payment — strictly restricted to parents (students receive 403).
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function initiateFeePayment(User $user, int $invoiceId, ?int $amountKobo = null): array
    {
        if (! $this->portalContext->isParent($user)) {
            throw new AuthorizationException('Only parents can pay school fees.');
        }

        $invoice = $this->getAuthorizedInvoice($user, $invoiceId);

        return $this->portalContext->initiateFeePayment(
            user: $user,
            invoiceId: (int) $invoice->getKey(),
            callbackUrl: url('/portal/fees/callback'),
        );
    }

    /**
     * Return AI insights strictly scoped to the parent's own children.
     *
     * @return Collection<int, AiInsight>
     */
    public function getChildInsights(User $user): Collection
    {
        $schoolId = (int) $user->school_id;
        $childIds = $this->portalContext->getAccessibleChildren($user)->pluck('id')->all();

        if ($childIds === []) {
            return new Collection;
        }

        return AiInsight::query()
            ->forSchool($schoolId)
            ->where('related_type', Student::class)
            ->whereIn('related_id', $childIds)
            ->latest('generated_at')
            ->limit(20)
            ->get();
    }

    /**
     * Scoped AI assistant for parents/students — never exposes school-wide admin numbers to parents/students.
     */
    public function askScopedAI(User $user, string $question): AiChatLog
    {
        $schoolId = (int) $user->school_id;
        $role = $this->resolvePrimaryRole($user);

        if (in_array($role, ['admin', 'super_admin', 'principal', 'teacher'], true)) {
            return $this->aiService->askScholaraAI($question, (int) $user->getKey());
        }

        $children = $this->portalContext->getAccessibleChildren($user);
        $childIds = $children->pluck('id')->all();
        $normalized = strtolower(trim($question));

        if ($childIds === []) {
            $answer = 'No student profile is linked to your account yet.';
            $sources = [];
        } elseif (str_contains($normalized, 'fee') || str_contains($normalized, 'owed') || str_contains($normalized, 'balance')) {
            $owedKobo = (int) Invoice::query()
                ->forSchool($schoolId)
                ->whereIn('student_id', $childIds)
                ->where('status', '!=', 'cancelled')
                ->sum('balance_kobo');
            $answer = 'Total outstanding fees for your linked child(ren) is '.FeeService::formatKobo($owedKobo).'.';
            $sources = ['invoices'];
        } elseif (str_contains($normalized, 'remark') || str_contains($normalized, 'performance') || str_contains($normalized, 'result')) {
            $termId = Term::query()->forSchool($schoolId)->where('is_current', true)->value('id');
            $firstChild = $children->first();
            if ($termId !== null && $firstChild !== null) {
                $remark = $this->aiService->generateTeacherRemark((int) $firstChild->getKey(), (int) $termId);
                $answer = "AI Suggestion for {$firstChild->full_name}: {$remark['remark']}";
                $sources = ['results', 'attendances'];
            } else {
                $answer = 'Term performance data is not available yet.';
                $sources = [];
            }
        } else {
            $answer = 'I can help with your child\'s fee balance and term performance remark. Try asking: "What is my fee balance?" or "How is my child performing?"';
            $sources = [];
        }

        return AiChatLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'user_id' => $user->getKey(),
            'question' => trim($question),
            'answer' => $answer,
            'context' => ['scope' => $role, 'sources' => $sources],
            'tokens_used' => max(12, (int) ceil((strlen($question) + strlen($answer)) / 4)),
            'created_at' => now(),
        ]);
    }

    /**
     * Send a message from parent/student to a teacher in the same school.
     */
    public function sendMessage(User $sender, int $receiverId, string $body, ?string $subject = null): Message
    {
        $schoolId = (int) $sender->school_id;
        User::query()->forSchool($schoolId)->findOrFail($receiverId);

        return Message::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'sender_id' => $sender->getKey(),
            'receiver_id' => $receiverId,
            'subject' => $subject,
            'body' => trim($body),
            'is_read' => false,
        ]);
    }

    public function resolvePrimaryRole(User $user): string
    {
        if ($user->is_super_admin) {
            return 'admin';
        }

        $schoolId = $user->school_id;
        $checker = function () use ($user): string {
            if ($user->hasAnyRole(['super_admin', 'admin', 'school_admin', 'principal'])) {
                return 'admin';
            }
            if ($user->hasAnyRole(['teacher', 'hod'])) {
                return 'teacher';
            }
            if ($user->hasRole('parent')) {
                return 'parent';
            }
            if ($user->hasRole('student')) {
                return 'student';
            }

            return 'parent';
        };

        return $schoolId !== null
            ? $this->tenantContext->runFor((int) $schoolId, $checker)
            : $checker();
    }
}
