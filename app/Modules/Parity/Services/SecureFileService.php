<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Models\User;
use App\Modules\Parity\Models\SchoolFile;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;

class SecureFileService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    public function storeAndRegister(int $schoolId, string $category, UploadedFile|string $file, string $fileName, ?int $uploadedBy = null): SchoolFile
    {
        $relativePath = $this->storageService->storeFile($schoolId, $category, $file, $fileName);

        return SchoolFile::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'file_name' => basename($fileName),
            'path' => $relativePath,
            'category' => $category,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * Strictly verify that the authenticated user belongs to the same school as the file.
     * Never exposes direct storage paths; throws 403 AuthorizationException on cross-school attempts.
     *
     * @throws AuthorizationException
     */
    public function authorizeFile(User $user, int $fileId): SchoolFile
    {
        /** @var SchoolFile $file */
        $file = SchoolFile::query()->withoutSchoolScope()->findOrFail($fileId);

        if (! $user->is_super_admin && (int) $user->school_id !== (int) $file->school_id) {
            throw new AuthorizationException('You are not authorized to download files from another school.');
        }

        return $file;
    }
}
