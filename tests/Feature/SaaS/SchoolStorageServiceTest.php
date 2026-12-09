<?php

use App\Modules\Core\Models\School;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;

it('creates isolated school subfolders, blocks cross-school path traversal, and creates zip backups', function (): void {
    $schoolA = School::factory()->create(['slug' => 'storage-test-a-'.uniqid()]);
    $schoolB = School::factory()->create(['slug' => 'storage-test-b-'.uniqid()]);

    $storage = app(SchoolStorageService::class);
    $baseA = $storage->ensureSchoolFolders($schoolA->id);

    foreach (SchoolStorageService::SUBFOLDERS as $sub) {
        expect(File::isDirectory($baseA.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub)))->toBeTrue();
    }

    $pathB = $storage->storeFile($schoolB->id, 'documents', 'secret-b-content', 'secret.txt');

    // School A cannot delete School B's file (path traversal / cross-tenant blocked)
    expect(fn () => $storage->deleteFile($schoolA->id, $pathB))
        ->toThrow(AuthorizationException::class);

    expect(fn () => $storage->deleteFile($schoolA->id, '../school-'.$schoolB->id.'/documents/secret.txt'))
        ->toThrow(AuthorizationException::class);

    // Zip backup creates archive inside school A's backups/ folder
    $storage->storeFile($schoolA->id, 'documents', 'hello-a', 'doc.txt');
    $zipPath = $storage->downloadSchoolBackup($schoolA->id);
    expect(File::exists($zipPath))->toBeTrue()
        ->and(str_ends_with($zipPath, '.zip'))->toBeTrue();

    // Clean up test directories
    File::deleteDirectory($storage->getSchoolBasePath($schoolA->id));
    File::deleteDirectory($storage->getSchoolBasePath($schoolB->id));
});
