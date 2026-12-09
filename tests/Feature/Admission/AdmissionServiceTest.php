<?php

use App\Modules\Admission\Models\Application;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Notifications\NewApplicationSubmittedNotification;
use App\Modules\Admission\Services\AdmissionService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SchoolService;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

it('submits an application and notifies school admins', function (): void {
    Notification::fake();

    $school = app(SchoolService::class)->create(
        data: ['name' => 'Beacon Academy'],
        adminData: [
            'name' => 'School Admin',
            'email' => 'admin@beacon.test',
            'password' => 'password123',
        ],
    );

    $service = app(AdmissionService::class);

    $application = $service->submitApplication([
        'school_id' => $school->id,
        'first_name' => 'Ada',
        'last_name' => 'Okafor',
        'gender' => 'female',
        'dob' => '2012-05-10',
        'class_applying_for' => 'JSS1',
        'guardian_name' => 'Chidi Okafor',
        'guardian_phone' => '08031234567',
        'guardian_email' => 'chidi@okafor.test',
        'guardian_relationship' => 'father',
        'address' => '12 Allen Avenue, Lagos',
    ]);

    expect($application)->toBeInstanceOf(Application::class)
        ->and($application->status)->toBe('pending')
        ->and($application->reference_code)->toStartWith('APP-');

    $admin = User::query()->forSchool($school)->where('email', 'admin@beacon.test')->first();
    Notification::assertSentTo($admin, NewApplicationSubmittedNotification::class);
});

it('admits an applicant, generates unique admission_no, parent + student accounts, pivot, and ID card PDF', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Emerald College']);
    $service = app(AdmissionService::class);

    $application = Application::factory()->forSchool($school)->create([
        'first_name' => 'Tunde',
        'last_name' => 'Bello',
        'dob' => now()->subYears(14)->toDateString(),
        'class_applying_for' => 'SS1',
        'guardian_name' => 'Amina Bello',
        'guardian_phone' => '08098765432',
        'guardian_email' => 'amina@bello.test',
        'guardian_relationship' => 'mother',
        'status' => 'offered',
    ]);

    $student = $service->admit($application);

    expect($student)->toBeInstanceOf(Student::class)
        ->and($student->admission_no)->toMatch('/^SCH-\d{4}-\d{5}$/')
        ->and($student->status)->toBe('active')
        ->and($student->parent_id)->not->toBeNull()
        ->and($student->user_id)->not->toBeNull()
        ->and($application->fresh()->status)->toBe('enrolled');

    $pivotExists = ParentChild::query()
        ->forSchool($school)
        ->where('parent_id', $student->parent_id)
        ->where('student_id', $student->id)
        ->exists();

    expect($pivotExists)->toBeTrue();

    app(TenantContext::class)->runFor($school->id, function () use ($student): void {
        expect($student->parent->hasRole('parent'))->toBeTrue()
            ->and($student->user->hasRole('student'))->toBeTrue();
    });

    $cardFullPath = storage_path('app/'.$student->id_card_path);
    expect($student->id_card_path)->not->toBeNull()
        ->and(File::exists($cardFullPath))->toBeTrue();

    File::delete($cardFullPath);
});

it('does not create a student login account for applicants under 13', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Junior Scholars']);
    $service = app(AdmissionService::class);

    $application = Application::factory()->forSchool($school)->create([
        'dob' => now()->subYears(9)->toDateString(),
        'status' => 'offered',
    ]);

    $student = $service->admit($application);

    expect($student->user_id)->toBeNull()
        ->and($student->parent_id)->not->toBeNull();

    File::delete(storage_path('app/'.$student->id_card_path));
});

it('handles invite, offer, reject, transfer, withdraw, and search workflows via AdmissionService', function (): void {
    $school = app(SchoolService::class)->create(['name' => 'Horizon High']);
    $service = app(AdmissionService::class);

    $app1 = Application::factory()->forSchool($school)->create(['status' => 'pending']);
    $service->inviteForTest($app1);
    expect($app1->fresh()->status)->toBe('invited_for_test');

    $service->makeOffer($app1, 88.5, 'Excellent math score');
    expect($app1->fresh()->status)->toBe('offered')
        ->and((float) $app1->fresh()->entrance_score)->toBe(88.5);

    $app2 = Application::factory()->forSchool($school)->create(['status' => 'pending']);
    $service->reject($app2, 'Incomplete documents');
    expect($app2->fresh()->status)->toBe('rejected')
        ->and($app2->fresh()->rejection_reason)->toBe('Incomplete documents');

    $student = $service->admit($app1->fresh());
    $service->transfer($student, 'SS2', 'A');
    $student->refresh();
    expect($student->schoolClass?->name)->toBe('SS2')
        ->and($student->arm)->toBe('A');

    app(TenantContext::class)->runFor($school->id, function () use ($service, $student): void {
        expect($service->getStudentsByClass((string) $student->class_id)->pluck('id'))->toContain($student->id)
            ->and($service->searchStudents($student->admission_no)->pluck('id'))->toContain($student->id);
    });

    $service->withdraw($student, 'Relocated abroad');
    expect($student->fresh()->status)->toBe('withdrawn')
        ->and($student->fresh()->withdrawal_reason)->toBe('Relocated abroad');

    if ($student->user_id !== null) {
        $studentUser = User::query()->withoutSchoolScope()->find($student->user_id);
        expect($studentUser->is_active)->toBeFalse()
            ->and($studentUser->deleted_at)->not->toBeNull();
    }

    File::delete(storage_path('app/'.$student->id_card_path));
});
