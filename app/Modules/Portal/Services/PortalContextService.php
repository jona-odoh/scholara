<?php

namespace App\Modules\Portal\Services;

use App\Modules\Academics\Models\Term;
use App\Modules\Academics\Services\AcademicsService;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\AI\Services\AIService;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Models\AppNotification;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Models\Assignment;
use App\Modules\Exams\Models\ReportCard;
use App\Modules\Exams\Models\Result;
use App\Modules\Exams\Services\ReportCardService;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Finance\Services\PaystackService;
use App\Modules\Finance\Services\ReceiptService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PortalContextService
{
    public const SESSION_CHILD_KEY = 'portal.active_child_id';

    public function __construct(
        protected TenantContext $tenantContext,
        protected FeeService $feeService,
        protected AttendanceService $attendanceService,
        protected AcademicsService $academicsService,
        protected PaystackService $paystackService,
        protected ReportCardService $reportCardService,
        protected ReceiptService $receiptService,
        protected AIService $aiService,
    ) {}

    public function isParent(User $user): bool
    {
        if ($user->school_id === null) {
            return false;
        }

        return $this->tenantContext->runFor(
            (int) $user->school_id,
            fn (): bool => $user->hasRole('parent'),
        );
    }

    public function isStudent(User $user): bool
    {
        if ($user->school_id === null) {
            return false;
        }

        return $this->tenantContext->runFor(
            (int) $user->school_id,
            fn (): bool => $user->hasRole('student') && ! $user->hasRole('parent'),
        );
    }

    /**
     * Return ONLY students that belong to this parent (via parent_id OR parent_children pivot)
     * or this student (via user_id), strictly scoped to $user->school_id.
     *
     * @return Collection<int, Student>
     */
    public function getAccessibleChildren(User $user): Collection
    {
        if ($user->school_id === null) {
            return new Collection;
        }

        $schoolId = (int) $user->school_id;

        if ($this->isParent($user)) {
            $pivotStudentIds = ParentChild::query()
                ->forSchool($schoolId)
                ->where('parent_id', $user->getKey())
                ->pluck('student_id')
                ->all();

            return Student::query()
                ->forSchool($schoolId)
                ->with(['schoolClass', 'school'])
                ->where(function ($query) use ($user, $pivotStudentIds): void {
                    $query->where('parent_id', $user->getKey());
                    if ($pivotStudentIds !== []) {
                        $query->orWhereIn('id', $pivotStudentIds);
                    }
                })
                ->orderBy('first_name')
                ->get();
        }

        if ($this->isStudent($user)) {
            return Student::query()
                ->forSchool($schoolId)
                ->with(['schoolClass', 'school'])
                ->where('user_id', $user->getKey())
                ->get();
        }

        return new Collection;
    }

    /**
     * Enforce strict tenant & parent/student ownership check.
     *
     * @throws AuthorizationException
     */
    public function assertCanAccessStudent(User $user, int|Student $student): Student
    {
        $studentId = $student instanceof Student ? $student->getKey() : $student;
        $accessible = $this->getAccessibleChildren($user);
        $matched = $accessible->firstWhere('id', $studentId);

        if ($matched === null) {
            throw new AuthorizationException('You do not have permission to access this student record.');
        }

        return $matched;
    }

    public function getActiveChild(User $user, ?int $requestedChildId = null): ?Student
    {
        if ($requestedChildId !== null) {
            return $this->assertCanAccessStudent($user, $requestedChildId);
        }

        $children = $this->getAccessibleChildren($user);

        if ($children->isEmpty()) {
            return null;
        }

        $sessionChildId = request()->hasSession() ? request()->session()->get(self::SESSION_CHILD_KEY) : null;
        if (is_numeric($sessionChildId)) {
            $matched = $children->firstWhere('id', (int) $sessionChildId);
            if ($matched !== null) {
                return $matched;
            }
        }

        $first = $children->first();
        if (request()->hasSession() && $first !== null) {
            request()->session()->put(self::SESSION_CHILD_KEY, $first->getKey());
        }

        return $first;
    }

    /**
     * @throws AuthorizationException
     */
    public function setActiveChild(User $user, int $studentId): Student
    {
        $student = $this->assertCanAccessStudent($user, $studentId);

        if (request()->hasSession()) {
            request()->session()->put(self::SESSION_CHILD_KEY, $student->getKey());
        }

        return $student;
    }

    /**
     * Build dashboard KPIs for the active child by delegating to existing module Services.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user, ?Student $student): array
    {
        $schoolId = (int) $user->school_id;
        $currentTerm = Term::query()->forSchool($schoolId)->where('is_current', true)->first()
            ?? Term::query()->forSchool($schoolId)->latest('id')->first();

        $unreadNotificationsCount = AppNotification::query()
            ->forSchool($schoolId)
            ->where('user_id', $user->getKey())
            ->where('is_read', false)
            ->count();

        $announcements = $this->getAnnouncementsForUser($user, $student)->take(3);

        if ($student === null) {
            return [
                'current_term' => $currentTerm,
                'fee_balance_kobo' => 0,
                'attendance_percentage' => 100.0,
                'average_score' => null,
                'assignments_due' => 0,
                'unread_notifications' => $unreadNotificationsCount,
                'announcements' => $announcements,
                'today_timetable' => collect(),
                'ai_widget' => null,
                'universal_widget' => null,
            ];
        }

        $feeBalanceKobo = (int) Invoice::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->where('status', '!=', 'cancelled')
            ->sum('balance_kobo');

        $attendancePct = $currentTerm !== null
            ? $this->attendanceService->getAttendancePercentage($student->getKey(), $currentTerm->getKey())
            : 100.0;

        $averageScore = null;
        if ($currentTerm !== null) {
            $publishedAvg = Result::query()
                ->forSchool($schoolId)
                ->where('student_id', $student->getKey())
                ->where('term_id', $currentTerm->getKey())
                ->where('is_published', true)
                ->avg('total');

            $averageScore = $publishedAvg !== null ? round((float) $publishedAvg, 2) : null;
        }

        $todayTimetable = collect();
        if ($currentTerm !== null && $student->class_id !== null) {
            $todayDay = now()->format('D');
            $todayTimetable = $this->academicsService
                ->getTimetableForClass((int) $student->class_id, $currentTerm->getKey())
                ->where('day_of_week', $todayDay)
                ->values();
        }

        $assignmentsDue = $student->class_id !== null
            ? Assignment::query()
                ->forSchool($schoolId)
                ->where('class_id', $student->class_id)
                ->where('is_published', true)
                ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->getKey()))
                ->count()
            : 0;

        $aiWidget = null;
        if ($currentTerm !== null) {
            $remarkData = $this->aiService->generateTeacherRemark((int) $student->getKey(), (int) $currentTerm->getKey());
            $intervention = $this->aiService->suggestIntervention((int) $student->getKey(), (int) $currentTerm->getKey());

            $aiWidget = [
                'remark' => $remarkData['remark'],
                'risk_level' => $intervention['is_at_risk']
                    ? ($intervention['risk_level'] === 'critical' ? 'Medium' : ucfirst($intervention['risk_level']))
                    : 'Low',
                'is_at_risk' => $intervention['is_at_risk'],
                'weakest_subject' => $intervention['weakest_subject'],
                'suggested_lesson' => $intervention['suggested_lesson'],
            ];
        }

        $schoolTypeService = app(\App\Modules\Universal\Services\SchoolTypeService::class);
        $effectiveType = $schoolTypeService->resolveEffectiveType($student->school, $student->schoolClass);
        $universalWidget = [
            'school_type' => $effectiveType,
            'terminology' => $schoolTypeService->getTerminology($effectiveType),
        ];

        if ($effectiveType === 'university') {
            $uniService = app(\App\Modules\Universal\Services\UniversityService::class);
            $universalWidget['gpa'] = $uniService->calculateGPA((int) $student->getKey(), 'first');
            $universalWidget['cgpa'] = $uniService->calculateCGPA((int) $student->getKey());
            $universalWidget['courses_count'] = \App\Modules\Universal\Models\UniversityEnrollment::query()
                ->forSchool($schoolId)
                ->where('student_id', $student->getKey())
                ->where('status', '!=', 'dropped')
                ->count();
        } elseif ($effectiveType === 'montessori') {
            $universalWidget['montessori'] = app(\App\Modules\Universal\Services\MontessoriService::class)
                ->getChildProgress((int) $student->getKey());
        } elseif ($effectiveType === 'vocational') {
            $universalWidget['competency_rate'] = app(\App\Modules\Universal\Services\VocationalService::class)
                ->getCompetencyRate($schoolId, (int) $student->getKey());
        } elseif ($effectiveType === 'islamic') {
            $universalWidget['quran'] = app(\App\Modules\Universal\Services\IslamicService::class)
                ->getMemorizationProgress((int) $student->getKey());
        } elseif ($effectiveType === 'special_needs') {
            $universalWidget['iep'] = app(\App\Modules\Universal\Services\SpecialNeedsService::class)
                ->getIEPProgress((int) $student->getKey());
        }

        return [
            'current_term' => $currentTerm,
            'fee_balance_kobo' => $feeBalanceKobo,
            'attendance_percentage' => $attendancePct,
            'average_score' => $averageScore,
            'assignments_due' => $assignmentsDue,
            'unread_notifications' => $unreadNotificationsCount,
            'announcements' => $announcements,
            'today_timetable' => $todayTimetable,
            'ai_widget' => $aiWidget,
            'universal_widget' => $universalWidget,
        ];
    }

    /**
     * @return Collection<int, Announcement>
     */
    public function getAnnouncementsForUser(User $user, ?Student $student = null): Collection
    {
        $schoolId = (int) $user->school_id;
        $roleAudience = $this->isStudent($user) ? 'students' : 'parents';
        $classId = $student?->class_id;

        return Announcement::query()
            ->forSchool($schoolId)
            ->whereNotNull('published_at')
            ->where(function ($query) use ($roleAudience, $classId): void {
                $query->whereIn('audience', ['all', $roleAudience]);
                if ($classId !== null) {
                    $query->orWhere(function ($q) use ($classId): void {
                        $q->where('audience', 'specific_class')
                            ->where('class_id', $classId);
                    });
                }
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * Initiate a Paystack payment for a parent's child invoice.
     * Students are strictly forbidden from paying fees.
     *
     * @return array{authorization_url: string, reference: string, payment_id: int}
     *
     * @throws AuthorizationException|ValidationException
     */
    public function initiateFeePayment(User $user, int $invoiceId, string $callbackUrl): array
    {
        if (! $this->isParent($user)) {
            throw new AuthorizationException('Only parents can initiate fee payments. Please contact your parent or guardian.');
        }

        $invoice = Invoice::query()
            ->forSchool((int) $user->school_id)
            ->findOrFail($invoiceId);

        $this->assertCanAccessStudent($user, (int) $invoice->student_id);

        if ((int) $invoice->balance_kobo <= 0) {
            throw ValidationException::withMessages([
                'invoice_id' => ['This invoice has no outstanding balance.'],
            ]);
        }

        $init = $this->paystackService->initializePayment(
            invoice: $invoice,
            amountKobo: (int) $invoice->balance_kobo,
            email: (string) $user->email,
            callbackUrl: $callbackUrl,
        );

        $payment = $this->feeService->recordPayment(
            invoiceId: $invoice->getKey(),
            amountKobo: (int) $invoice->balance_kobo,
            method: 'paystack',
            reference: $init['reference'],
        );

        return [
            'authorization_url' => $init['authorization_url'],
            'reference' => $init['reference'],
            'payment_id' => $payment->getKey(),
        ];
    }

    /**
     * Verify ownership + published status and return the Report Card PDF path.
     *
     * @throws AuthorizationException
     */
    public function resolveReportCardDownload(User $user, int $reportCardId): string
    {
        $reportCard = ReportCard::query()
            ->withoutSchoolScope()
            ->findOrFail($reportCardId);

        if ((int) $reportCard->school_id !== (int) $user->school_id) {
            throw new AuthorizationException('Cross-tenant report card access denied.');
        }

        $this->assertCanAccessStudent($user, (int) $reportCard->student_id);

        if (! $reportCard->is_published) {
            throw new AuthorizationException('Results and report card are not yet published.');
        }

        return $this->reportCardService->getFullPath($reportCard);
    }

    /**
     * Verify ownership + verified payment status and return Receipt PDF path.
     *
     * @throws AuthorizationException
     */
    public function resolveReceiptDownload(User $user, int $paymentId): string
    {
        $payment = Payment::query()
            ->withoutSchoolScope()
            ->findOrFail($paymentId);

        if ((int) $payment->school_id !== (int) $user->school_id) {
            throw new AuthorizationException('Cross-tenant receipt access denied.');
        }

        $this->assertCanAccessStudent($user, (int) $payment->student_id);

        if ($payment->status !== 'verified') {
            throw new AuthorizationException('Receipt is only available for verified payments.');
        }

        $receipt = $this->receiptService->generate($payment);

        return $this->receiptService->getFullPath($receipt);
    }

    /**
     * @throws ValidationException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Your current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);
    }
}
