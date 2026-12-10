<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Parity\Models\StudyMaterial;
use App\Modules\Parity\Models\Syllabus;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class AcademicContentService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function uploadSyllabus(array $data, UploadedFile|string|null $file = null): Syllabus
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $filePath = $data['file_path'] ?? null;

        if ($file !== null) {
            $filePath = $this->storageService->storeFile($schoolId, 'lessons', $file, $data['filename'] ?? null);
        }

        return Syllabus::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'file_path' => $filePath,
            'uploaded_by' => $data['uploaded_by'] ?? Auth::id(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function uploadStudyMaterial(array $data, UploadedFile|string|null $file = null): StudyMaterial
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $filePath = $data['file_path'] ?? null;

        if ($file !== null) {
            $filePath = $this->storageService->storeFile($schoolId, 'lessons', $file, $data['filename'] ?? null);
        }

        return StudyMaterial::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'file_path' => $filePath,
            'uploaded_by' => $data['uploaded_by'] ?? Auth::id(),
        ]);
    }
}
