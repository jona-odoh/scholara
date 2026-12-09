<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Services\CardService;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Support\Facades\File;

it('generates student ID card PDF inside the school isolated folder with correct QR payload', function (): void {
    $school = School::factory()->create(['slug' => 'card-test-'.uniqid()]);
    app(TenantContext::class)->setSchoolId($school->id);
    $admin = User::factory()->forSchool($school)->create();
    $student = Student::factory()->forSchool($school)->create(['created_by' => $admin->id]);

    $card = app(CardService::class)->generateStudentIDCard($student->id);
    $fullPath = storage_path('app'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $card->pdf_path));
    $decodedQr = json_decode($card->qr_data, true);

    expect(File::exists($fullPath))->toBeTrue()
        ->and($card->pdf_path)->toContain("school-{$school->id}-")
        ->and($card->pdf_path)->toContain('/id-cards/')
        ->and($decodedQr['admission_no'])->toBe($student->admission_no)
        ->and($decodedQr['school_id'])->toBe($school->id);

    File::deleteDirectory(app(SchoolStorageService::class)->getSchoolBasePath($school->id));
});
