<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Core\Models\School;
use App\Modules\SaaS\Models\SaaSSubscription;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class SchoolStorageService
{
    /** @var list<string> */
    public const SUBFOLDERS = [
        'students/photos',
        'staff/photos',
        'documents',
        'assignments',
        'lessons',
        'report-cards',
        'payslips',
        'library/ebooks',
        'id-cards',
        'certificates',
        'gallery',
        'backups',
        'temp',
    ];

    /**
     * Create isolated folder hierarchy for a school under storage/app/uploads/school-{id}-{slug}/.
     */
    public function ensureSchoolFolders(int $schoolId): string
    {
        $base = $this->getSchoolBasePath($schoolId);
        File::ensureDirectoryExists($base);

        foreach (self::SUBFOLDERS as $sub) {
            File::ensureDirectoryExists($base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub));
        }

        return $base;
    }

    public function getSchoolFolderName(int $schoolId): string
    {
        /** @var School $school */
        $school = School::query()->findOrFail($schoolId);
        $slug = Str::slug((string) ($school->slug ?: $school->name)) ?: 'school';

        return "school-{$school->getKey()}-{$slug}";
    }

    public function getSchoolBasePath(int $schoolId): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.$this->getSchoolFolderName($schoolId));
    }

    /**
     * Return full directory path for a school category (auto-creating if needed).
     *
     * @throws AuthorizationException
     */
    public function getPath(int $schoolId, string $category): string
    {
        $cleanCategory = trim(str_replace('\\', '/', $category), '/');
        if (str_contains($cleanCategory, '..')) {
            throw new AuthorizationException('Invalid storage category path.');
        }

        $base = $this->ensureSchoolFolders($schoolId);
        $full = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $cleanCategory);
        File::ensureDirectoryExists($full);

        return rtrim($full, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    }

    /**
     * Store an uploaded file or raw binary string in the school's isolated folder, enforcing storage quota.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function storeFile(
        int $schoolId,
        string $category,
        UploadedFile|string $file,
        ?string $filename = null,
    ): string {
        $dir = $this->getPath($schoolId, $category);

        $fileBytes = $file instanceof UploadedFile ? (int) $file->getSize() : strlen($file);
        $usage = $this->getStorageUsage($schoolId);
        $limitBytes = $usage['limit_mb'] * 1024 * 1024;

        if ($limitBytes > 0 && ($usage['used_bytes'] + $fileBytes) > $limitBytes) {
            throw ValidationException::withMessages([
                'file' => ["Storage quota exceeded ({$usage['used_mb']} MB / {$usage['limit_mb']} MB). Upgrade your plan to upload more files."],
            ]);
        }

        $safeName = $filename !== null
            ? basename(str_replace('\\', '/', $filename))
            : ($file instanceof UploadedFile ? Str::random(12).'-'.basename($file->getClientOriginalName()) : Str::random(16).'.bin');

        $targetFullPath = $dir.$safeName;

        if ($file instanceof UploadedFile) {
            File::put($targetFullPath, $file->get());
        } else {
            File::put($targetFullPath, $file);
        }

        $cleanCategory = trim(str_replace('\\', '/', $category), '/');

        return 'uploads/'.$this->getSchoolFolderName($schoolId).'/'.$cleanCategory.'/'.$safeName;
    }

    /**
     * Delete a file ONLY if it resides strictly inside this school's folder (blocks path traversal).
     *
     * @throws AuthorizationException
     */
    public function deleteFile(int $schoolId, string $relativeOrFullPath): bool
    {
        $base = $this->ensureSchoolFolders($schoolId);
        $realBase = realpath($base) ?: $base;

        // Normalize candidate path
        if (str_contains($relativeOrFullPath, '..')) {
            throw new AuthorizationException('Path traversal attempt blocked.');
        }

        $candidate = str_starts_with($relativeOrFullPath, $realBase)
            ? $relativeOrFullPath
            : storage_path('app'.DIRECTORY_SEPARATOR.ltrim(str_replace('/', DIRECTORY_SEPARATOR, $relativeOrFullPath), DIRECTORY_SEPARATOR));

        $realCandidate = realpath($candidate);
        if ($realCandidate === false) {
            // Even if file doesn't exist, check prefix against school folder
            $normalizedBase = strtolower(str_replace('\\', '/', rtrim($realBase, '/\\')).'/');
            $normalizedCandidate = strtolower(str_replace('\\', '/', $candidate));
            if (! str_starts_with($normalizedCandidate, $normalizedBase)) {
                throw new AuthorizationException('Access denied: file does not belong to this school.');
            }

            return false;
        }

        $normalizedBase = strtolower(str_replace('\\', '/', rtrim($realBase, '/\\')).'/');
        $normalizedReal = strtolower(str_replace('\\', '/', $realCandidate));

        if (! str_starts_with($normalizedReal, $normalizedBase)) {
            throw new AuthorizationException('Access denied: cannot delete files belonging to another school.');
        }

        return File::delete($realCandidate);
    }

    /**
     * Sum bytes in school folder and return usage against active SaaS plan limit.
     *
     * @return array{used_bytes: int, used_kb: float, used_mb: float, limit_mb: int}
     */
    public function getStorageUsage(int $schoolId): array
    {
        $base = $this->ensureSchoolFolders($schoolId);
        $bytes = 0;

        foreach (File::allFiles($base) as $file) {
            $bytes += $file->getSize();
        }

        $subscription = SaaSSubscription::query()
            ->withoutSchoolScope()
            ->with('plan')
            ->where('school_id', $schoolId)
            ->whereIn('status', ['active', 'trialing', 'past_due'])
            ->latest('id')
            ->first();

        $limitMb = (int) ($subscription?->plan?->max_storage_mb ?? 1024);

        return [
            'used_bytes' => $bytes,
            'used_kb' => round($bytes / 1024, 2),
            'used_mb' => round($bytes / (1024 * 1024), 2),
            'limit_mb' => $limitMb,
        ];
    }

    /**
     * Zip the entire school folder (excluding backups/) into backups/backup-{date}.zip.
     */
    public function downloadSchoolBackup(int $schoolId): string
    {
        $base = $this->ensureSchoolFolders($schoolId);
        $backupsDir = $this->getPath($schoolId, 'backups');
        $zipFilename = 'backup-'.now()->format('Y-m-d-His').'.zip';
        $zipPath = $backupsDir.$zipFilename;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Unable to create school backup zip at {$zipPath}.");
        }

        $normalizedBase = rtrim(str_replace('\\', '/', $base), '/').'/';

        foreach (File::allFiles($base) as $file) {
            $filePath = str_replace('\\', '/', $file->getRealPath());
            $relative = ltrim(str_replace($normalizedBase, '', $filePath), '/');

            // Skip previous backups to prevent recursive zip bloat
            if (str_starts_with($relative, 'backups/')) {
                continue;
            }

            $zip->addFile($file->getRealPath(), $relative);
        }

        // Ensure archive is non-empty even for freshly created schools
        $zip->addFromString('manifest.json', json_encode([
            'school_id' => $schoolId,
            'generated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));

        $zip->close();

        return $zipPath;
    }
}
