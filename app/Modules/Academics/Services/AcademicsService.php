<?php

namespace App\Modules\Academics\Services;

use App\Modules\Academics\Models\ClassSubject;
use App\Modules\Academics\Models\LessonPlan;
use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Academics\Models\Term;
use App\Modules\Academics\Models\Timetable;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AcademicsService
{
    public const TOTAL_TERM_WEEKS = 14;

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTerm(array $data): Term
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return DB::transaction(function () use ($schoolId, $data): Term {
            $isCurrent = (bool) ($data['is_current'] ?? false);

            if ($isCurrent) {
                Term::query()
                    ->forSchool($schoolId)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            return Term::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'academic_year_id' => $data['academic_year_id'],
                'name' => $data['name'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_current' => $isCurrent,
            ]);
        });
    }

    public function setCurrentTerm(Term $term): Term
    {
        return DB::transaction(function () use ($term): Term {
            Term::query()
                ->forSchool($term->school_id)
                ->whereKeyNot($term->getKey())
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $term->update(['is_current' => true]);

            return $term->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClass(array $data): SchoolClass
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return SchoolClass::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'academic_year_id' => $data['academic_year_id'] ?? null,
            'name' => $data['name'],
            'arm' => $data['arm'] ?? 'None',
            'capacity' => $data['capacity'] ?? 30,
            'class_teacher_id' => $data['class_teacher_id'] ?? null,
            'room' => $data['room'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function assignClassTeacher(SchoolClass $schoolClass, User $teacher): SchoolClass
    {
        $this->assertUserIsSchoolTeacher($teacher, (int) $schoolClass->school_id);

        $schoolClass->update([
            'class_teacher_id' => $teacher->getKey(),
        ]);

        return $schoolClass->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubject(array $data): Subject
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Subject::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'name' => $data['name'],
            'code' => strtoupper((string) $data['code']),
            'department' => $data['department'] ?? 'General',
            'is_core' => (bool) ($data['is_core'] ?? true),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Assign a teacher to a subject for a specific class, preventing duplicates
     * and verifying the user belongs to the school and holds the 'teacher' role.
     *
     * @throws ValidationException
     */
    public function assignTeacherToClassSubject(
        SchoolClass $schoolClass,
        Subject $subject,
        User $teacher,
    ): ClassSubject {
        $schoolId = (int) $schoolClass->school_id;

        if ((int) $subject->school_id !== $schoolId) {
            throw ValidationException::withMessages([
                'subject_id' => ['Subject does not belong to the same school as the class.'],
            ]);
        }

        $this->assertUserIsSchoolTeacher($teacher, $schoolId);

        $duplicate = ClassSubject::query()
            ->forSchool($schoolId)
            ->where('class_id', $schoolClass->getKey())
            ->where('subject_id', $subject->getKey())
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'subject_id' => ["Subject '{$subject->name}' is already assigned to class '{$schoolClass->display_name}'."],
            ]);
        }

        return ClassSubject::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => $schoolClass->getKey(),
            'subject_id' => $subject->getKey(),
            'teacher_id' => $teacher->getKey(),
        ]);
    }

    /**
     * Create a timetable slot while enforcing:
     * 1) ends_at > starts_at
     * 2) Class cannot have 2 subjects on the same day + period in the same term
     * 3) Teacher cannot teach 2 classes on the same day + period in the same term
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createTimetableSlot(array $data): Timetable
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        $this->validateTimetableSlot($schoolId, $data);

        return Timetable::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'teacher_id' => $data['teacher_id'],
            'day_of_week' => $data['day_of_week'],
            'period' => (int) $data['period'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'room' => $data['room'] ?? null,
            'term_id' => $data['term_id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateTimetableSlot(Timetable $timetable, array $data): Timetable
    {
        $merged = array_merge($timetable->only([
            'school_id',
            'class_id',
            'subject_id',
            'teacher_id',
            'day_of_week',
            'period',
            'starts_at',
            'ends_at',
            'room',
            'term_id',
        ]), $data);

        $this->validateTimetableSlot((int) $timetable->school_id, $merged, $timetable->getKey());

        $timetable->update($merged);

        return $timetable->refresh();
    }

    /**
     * @return Collection<int, Timetable>
     */
    public function getTimetableForClass(SchoolClass|int $schoolClass, Term|int $term): Collection
    {
        $classId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;
        $termId = $term instanceof Term ? $term->getKey() : $term;

        return Timetable::query()
            ->with(['subject', 'teacher'])
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->orderBy('day_of_week')
            ->orderBy('period')
            ->get();
    }

    /**
     * @return Collection<int, Timetable>
     */
    public function getTimetableForTeacher(User|int $teacher, Term|int $term): Collection
    {
        $teacherId = $teacher instanceof User ? $teacher->getKey() : $teacher;
        $termId = $term instanceof Term ? $term->getKey() : $term;

        return Timetable::query()
            ->with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacherId)
            ->where('term_id', $termId)
            ->orderBy('day_of_week')
            ->orderBy('period')
            ->get();
    }

    /**
     * Approve a lesson plan (restricted to HOD / Admin via LessonPlanPolicy).
     *
     * @throws AuthorizationException
     */
    public function approveLessonPlan(LessonPlan $lessonPlan, ?User $actor = null): LessonPlan
    {
        $user = $actor ?? Auth::user();

        if ($user === null || ! Gate::forUser($user)->allows('approve', $lessonPlan)) {
            throw new AuthorizationException('Only an HOD or School Admin can approve lesson plans.');
        }

        $lessonPlan->update(['status' => 'approved']);

        return $lessonPlan->refresh();
    }

    /**
     * Calculate syllabus coverage percentage: (approved lesson_plans / 14 weeks) * 100.
     */
    public function getSyllabusCoverage(
        User|int $teacher,
        Subject|int $subject,
        SchoolClass|int $schoolClass,
        Term|int $term,
    ): float {
        $teacherId = $teacher instanceof User ? $teacher->getKey() : $teacher;
        $subjectId = $subject instanceof Subject ? $subject->getKey() : $subject;
        $classId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;
        $termId = $term instanceof Term ? $term->getKey() : $term;

        $approvedCount = LessonPlan::query()
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->where('class_id', $classId)
            ->where('term_id', $termId)
            ->where('status', 'approved')
            ->count();

        $percentage = ($approvedCount / self::TOTAL_TERM_WEEKS) * 100;

        return round(min(100.0, $percentage), 2);
    }

    /**
     * Placeholder stub for student promotion — full implementation will be
     * completed in the Exams module step once terminal results are available.
     *
     * @param  list<int>  $studentIds
     * @return array{status: string, from_class_id: int, to_class_id: int, promoted_count: int}
     */
    public function promoteStudents(SchoolClass $fromClass, SchoolClass $toClass, array $studentIds = []): array
    {
        return [
            'status' => 'pending_exams_module',
            'from_class_id' => $fromClass->getKey(),
            'to_class_id' => $toClass->getKey(),
            'promoted_count' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    protected function validateTimetableSlot(int $schoolId, array $data, ?int $ignoreId = null): void
    {
        $startsAt = strtotime((string) ($data['starts_at'] ?? ''));
        $endsAt = strtotime((string) ($data['ends_at'] ?? ''));

        if ($startsAt === false || $endsAt === false || $endsAt <= $startsAt) {
            throw ValidationException::withMessages([
                'ends_at' => ['End time must be strictly after start time.'],
            ]);
        }

        $period = (int) ($data['period'] ?? 0);
        if ($period < 1 || $period > 10) {
            throw ValidationException::withMessages([
                'period' => ['Period must be between 1 and 10.'],
            ]);
        }

        $classClash = Timetable::query()
            ->forSchool($schoolId)
            ->where('class_id', $data['class_id'])
            ->where('term_id', $data['term_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('period', $period)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if ($classClash) {
            throw ValidationException::withMessages([
                'period' => ["Class already has a subject scheduled on {$data['day_of_week']} period {$period}."],
            ]);
        }

        $teacherClash = Timetable::query()
            ->forSchool($schoolId)
            ->where('teacher_id', $data['teacher_id'])
            ->where('term_id', $data['term_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('period', $period)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if ($teacherClash) {
            throw ValidationException::withMessages([
                'teacher_id' => ["Teacher is already assigned to another class on {$data['day_of_week']} period {$period}."],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    protected function assertUserIsSchoolTeacher(User $teacher, int $schoolId): void
    {
        if (! $teacher->exists || (int) $teacher->school_id !== $schoolId) {
            throw ValidationException::withMessages([
                'teacher_id' => ['Selected teacher does not belong to this school.'],
            ]);
        }

        $isTeacher = $this->tenantContext->runFor($schoolId, fn (): bool => $teacher->hasRole('teacher'));

        if (! $isTeacher) {
            throw ValidationException::withMessages([
                'teacher_id' => ['Selected user must have the teacher role.'],
            ]);
        }
    }
}
