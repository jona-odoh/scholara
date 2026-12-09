<?php

namespace App\Modules\Admission\Services;

use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Models\Document;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Notifications\NewApplicationSubmittedNotification;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AdmissionService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected IDCardService $idCardService,
    ) {}

    /**
     * Submit a new admission application, persist uploaded documents,
     * and notify school administrators.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function submitApplication(array $data, array $uploadedFiles = []): Application
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        $application = DB::transaction(function () use ($schoolId, $data, $uploadedFiles): Application {
            $storedDocuments = [];

            $application = Application::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'reference_code' => $this->generateReferenceCode($schoolId),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'gender' => $data['gender'],
                'dob' => $data['dob'],
                'class_applying_for' => $data['class_applying_for'],
                'term' => $data['term'] ?? null,
                'guardian_name' => $data['guardian_name'],
                'guardian_phone' => $data['guardian_phone'],
                'guardian_email' => $data['guardian_email'],
                'guardian_relationship' => $data['guardian_relationship'] ?? 'guardian',
                'previous_school' => $data['previous_school'] ?? null,
                'address' => $data['address'],
                'status' => 'pending',
                'documents' => [],
                'applied_at' => now(),
            ]);

            foreach ($uploadedFiles as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $path = $file->store("admissions/{$schoolId}/applications/{$application->getKey()}", 'local');
                $originalName = $file->getClientOriginalName();

                Document::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'documentable_type' => Application::class,
                    'documentable_id' => $application->getKey(),
                    'type' => 'other',
                    'file_path' => $path,
                    'file_name' => $originalName,
                    'uploaded_by' => Auth::id(),
                ]);

                $storedDocuments[] = [
                    'name' => $originalName,
                    'path' => $path,
                ];
            }

            if ($storedDocuments !== []) {
                $application->update(['documents' => $storedDocuments]);
            }

            return $application->refresh();
        });

        $this->notifySchoolAdmins($application);

        return $application;
    }

    public function inviteForTest(Application $application, ?User $actor = null): Application
    {
        $application->update([
            'status' => 'invited_for_test',
            'processed_by' => $actor?->getKey() ?? Auth::id(),
        ]);

        return $application->refresh();
    }

    /**
     * @param  iterable<int, Application>  $applications
     */
    public function bulkInviteForTest(iterable $applications, ?User $actor = null): int
    {
        $count = 0;

        foreach ($applications as $application) {
            if ($application->status === 'pending') {
                $this->inviteForTest($application, $actor);
                $count++;
            }
        }

        return $count;
    }

    public function makeOffer(Application $application, float $score, string $notes = '', ?User $actor = null): Application
    {
        $application->update([
            'status' => 'offered',
            'entrance_score' => $score,
            'interview_notes' => $notes,
            'processed_by' => $actor?->getKey() ?? Auth::id(),
        ]);

        return $application->refresh();
    }

    /**
     * Core Admission Workflow:
     * 1) Generate unique SCH-{YEAR}-{RANDOM5} admission_no per school
     * 2) Create or find Parent user with school-scoped 'parent' role
     * 3) Create Student user (if age >= 13) with school-scoped 'student' role
     * 4) Create Student record linked to parent_id + user_id
     * 5) Create parent_children pivot
     * 6) Mark Application as enrolled
     * 7) Generate Student ID Card PDF
     */
    public function admit(Application $application, ?User $actor = null): Student
    {
        $schoolId = (int) $application->school_id;
        $school = School::query()->findOrFail($schoolId);

        $student = DB::transaction(function () use ($application, $school, $schoolId, $actor): Student {
            return $this->tenantContext->runFor($schoolId, function () use ($application, $school, $schoolId, $actor): Student {
                $admissionNo = $this->generateUniqueAdmissionNumber($schoolId);

                Role::query()->firstOrCreate([
                    'name' => 'parent',
                    'guard_name' => 'web',
                    'school_id' => $schoolId,
                ]);

                Role::query()->firstOrCreate([
                    'name' => 'student',
                    'guard_name' => 'web',
                    'school_id' => $schoolId,
                ]);

                // 2) Create or find Parent User
                $parent = User::query()
                    ->withoutSchoolScope()
                    ->where('email', $application->guardian_email)
                    ->first();

                if ($parent === null) {
                    $parent = User::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'name' => $application->guardian_name,
                        'email' => $application->guardian_email,
                        'phone' => $application->guardian_phone,
                        'password' => Hash::make(Str::random(8)),
                        'is_active' => true,
                        'is_super_admin' => false,
                    ]);
                }

                if (! $parent->hasRole('parent')) {
                    $parent->assignRole('parent');
                }

                // 3) Create Student User login (only if age >= 13)
                $studentUser = null;
                $age = Carbon::parse($application->dob)->age;

                if ($age >= 13) {
                    $studentEmail = strtolower($admissionNo).'@'.$school->slug.'.scholara.local';

                    $studentUser = User::query()->forSchool($schoolId)->create([
                        'school_id' => $schoolId,
                        'name' => $application->full_name,
                        'email' => $studentEmail,
                        'phone' => null,
                        'password' => Hash::make(Str::random(8)),
                        'is_active' => true,
                        'is_super_admin' => false,
                    ]);

                    $studentUser->assignRole('student');
                }

                // 4) Create Student record
                $student = Student::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'user_id' => $studentUser?->getKey(),
                    'parent_id' => $parent->getKey(),
                    'admission_no' => $admissionNo,
                    'first_name' => $application->first_name,
                    'last_name' => $application->last_name,
                    'middle_name' => $application->middle_name,
                    'gender' => $application->gender,
                    'dob' => $application->dob,
                    'class_id' => $application->class_applying_for,
                    'arm' => null,
                    'admission_date' => now()->toDateString(),
                    'status' => 'active',
                    'address' => $application->address,
                    'emergency_contact_name' => $application->guardian_name,
                    'emergency_contact_phone' => $application->guardian_phone,
                    'created_by' => $actor?->getKey() ?? Auth::id(),
                ]);

                // 5) Create parent_children pivot
                ParentChild::query()->forSchool($schoolId)->firstOrCreate(
                    [
                        'parent_id' => $parent->getKey(),
                        'student_id' => $student->getKey(),
                    ],
                    [
                        'school_id' => $schoolId,
                        'relationship' => $application->guardian_relationship ?? 'guardian',
                        'is_primary' => true,
                    ],
                );

                // 6) Update Application status to enrolled
                $application->update([
                    'status' => 'enrolled',
                    'processed_by' => $actor?->getKey() ?? Auth::id(),
                ]);

                return $student;
            });
        });

        // 7) Generate ID Card PDF
        $this->idCardService->generate($student);

        return $student->fresh(['school', 'parent', 'user']);
    }

    public function reject(Application $application, string $reason, ?User $actor = null): Application
    {
        $application->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'processed_by' => $actor?->getKey() ?? Auth::id(),
        ]);

        return $application->refresh();
    }

    public function withdraw(Student $student, string $reason, ?User $actor = null): Student
    {
        return DB::transaction(function () use ($student, $reason, $actor): Student {
            $student->update([
                'status' => 'withdrawn',
                'withdrawal_reason' => $reason,
            ]);

            if ($student->user_id !== null) {
                $user = User::query()->withoutSchoolScope()->find($student->user_id);
                if ($user !== null) {
                    $user->forceFill([
                        'is_active' => false,
                        'deleted_at' => now(),
                    ])->save();
                }
            }

            Log::info('Student withdrawn', [
                'school_id' => $student->school_id,
                'student_id' => $student->getKey(),
                'admission_no' => $student->admission_no,
                'reason' => $reason,
                'processed_by' => $actor?->getKey() ?? Auth::id(),
            ]);

            return $student->refresh();
        });
    }

    public function transfer(Student $student, string $newClass, ?string $arm = null): Student
    {
        $previousClass = $student->class_id;

        $student->update([
            'class_id' => $newClass,
            'arm' => $arm ?? $student->arm,
        ]);

        Log::info('Student transferred class', [
            'school_id' => $student->school_id,
            'student_id' => $student->getKey(),
            'admission_no' => $student->admission_no,
            'from_class' => $previousClass,
            'to_class' => $newClass,
            'arm' => $student->arm,
        ]);

        return $student->refresh();
    }

    /**
     * @return Collection<int, Student>
     */
    public function getStudentsByClass(string $classId): Collection
    {
        return Student::query()
            ->where('class_id', $classId)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * @return Collection<int, Student>
     */
    public function searchStudents(string $query): Collection
    {
        $term = '%'.trim($query).'%';

        return Student::query()
            ->with('parent')
            ->where(function ($builder) use ($term): void {
                $builder->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('admission_no', 'like', $term)
                    ->orWhereHas('parent', fn ($q) => $q->where('phone', 'like', $term));
            })
            ->orderBy('last_name')
            ->get();
    }

    public function generateUniqueAdmissionNumber(int $schoolId): string
    {
        $year = date('Y');

        do {
            $random = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $admissionNo = "SCH-{$year}-{$random}";
        } while (
            Student::withTrashed()
                ->forSchool($schoolId)
                ->where('admission_no', $admissionNo)
                ->exists()
        );

        return $admissionNo;
    }

    protected function generateReferenceCode(int $schoolId): string
    {
        $year = date('Y');

        do {
            $code = 'APP-'.$year.'-'.strtoupper(Str::random(6));
        } while (
            Application::withTrashed()
                ->forSchool($schoolId)
                ->where('reference_code', $code)
                ->exists()
        );

        return $code;
    }

    protected function notifySchoolAdmins(Application $application): void
    {
        $schoolId = (int) $application->school_id;

        $this->tenantContext->runFor($schoolId, function () use ($application, $schoolId): void {
            $admins = User::query()
                ->forSchool($schoolId)
                ->where('is_active', true)
                ->get()
                ->filter(fn (User $user): bool => $user->is_super_admin || $user->hasAnyRole(['admin', 'school_admin', 'super_admin']));

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new NewApplicationSubmittedNotification($application));
            }
        });
    }
}
