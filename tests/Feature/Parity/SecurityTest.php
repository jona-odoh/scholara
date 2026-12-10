<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Library\Services\LibraryService;
use App\Modules\Parity\Services\GoogleOAuthService;
use App\Modules\Parity\Services\SecureFileService;
use App\Modules\Parity\Services\TwoFactorService;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Support\Facades\File;

it('blocks cross-school file download (403), prevents SQL injection, enforces 2FA, and supports Google OAuth', function (): void {
    $schoolA = School::factory()->create(['slug' => 'sec-a-'.uniqid()]);
    $schoolB = School::factory()->create(['slug' => 'sec-b-'.uniqid()]);

    $userA = User::factory()->forSchool($schoolA)->create(['is_super_admin' => false]);
    $userB = User::factory()->forSchool($schoolB)->create(['is_super_admin' => false]);

    // 1. Secure File Download: School B user CANNOT download School A's file (403)
    $fileA = app(SecureFileService::class)->storeAndRegister(
        schoolId: $schoolA->id,
        category: 'documents',
        file: 'confidential-school-a-pdf',
        fileName: 'confidential.txt',
        uploadedBy: $userA->id,
    );

    $tokenB = $userB->createToken('test-b')->plainTextToken;
    $this->withToken($tokenB)->get("/api/files/{$fileA->id}/download")->assertForbidden();

    \Illuminate\Support\Facades\Auth::forgetGuards();
    $tokenA = $userA->createToken('test-a')->plainTextToken;
    $this->withToken($tokenA)->get("/api/files/{$fileA->id}/download")->assertOk();

    // 2. SQL Injection attempt via search parameter returns cleanly without SQL error
    app(TenantContext::class)->setSchoolId($schoolA->id);
    $malicious = "'; DROP TABLE books; --";
    $results = app(LibraryService::class)->searchBooks($malicious, null, $schoolA->id);
    expect($results)->toHaveCount(0);

    // 3. 2FA bypass fails; valid 6-digit code works once and cannot be replayed
    $twoFactor = app(TwoFactorService::class);
    $twoFactor->toggle($userA, true);
    $codeRecord = $twoFactor->generateCode($userA);

    expect($twoFactor->verifyCode($userA, '000000'))->toBeFalse()
        ->and($twoFactor->verifyCode($userA, $codeRecord->code))->toBeTrue()
        ->and($twoFactor->verifyCode($userA, $codeRecord->code))->toBeFalse();

    // 4. Google OAuth creates/links user cleanly
    $oauthUser = app(GoogleOAuthService::class)->findOrCreateUser(
        googleId: 'google-uid-12345',
        email: 'oauth-new@scholara.test',
        name: 'OAuth Test User',
        schoolId: $schoolA->id,
    );
    expect($oauthUser->google_id)->toBe('google-uid-12345')
        ->and($oauthUser->email)->toBe('oauth-new@scholara.test');

    // Clean up test folders
    $storage = app(SchoolStorageService::class);
    File::deleteDirectory($storage->getSchoolBasePath($schoolA->id));
    File::deleteDirectory($storage->getSchoolBasePath($schoolB->id));
});
