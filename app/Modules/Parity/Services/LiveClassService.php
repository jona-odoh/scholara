<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Parity\Models\LiveClass;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LiveClassService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Create a live class after validating Zoom or Google Meet URL.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createLiveClass(array $data): LiveClass
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $platform = strtolower((string) ($data['platform'] ?? 'zoom'));
        $url = trim((string) ($data['meeting_url'] ?? ''));

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages([
                'meeting_url' => ['A valid HTTPS meeting URL is required.'],
            ]);
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $validZoom = $platform === 'zoom' && (str_ends_with($host, 'zoom.us') || str_ends_with($host, 'zoom.com'));
        $validMeet = $platform === 'google_meet' && $host === 'meet.google.com';

        if (! $validZoom && ! $validMeet) {
            throw ValidationException::withMessages([
                'meeting_url' => ["Meeting URL must be a valid {$platform} link (zoom.us or meet.google.com)."],
            ]);
        }

        return LiveClass::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'class_id' => (int) $data['class_id'],
            'subject_id' => (int) $data['subject_id'],
            'teacher_id' => (int) ($data['teacher_id'] ?? Auth::id()),
            'title' => trim((string) $data['title']),
            'platform' => $platform,
            'meeting_url' => $url,
            'meeting_id' => $data['meeting_id'] ?? null,
            'password' => $data['password'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'duration' => max(15, (int) ($data['duration'] ?? 45)),
            'status' => $data['status'] ?? 'scheduled',
        ]);
    }

    /**
     * @return Collection<int, LiveClass>
     */
    public function getUpcomingForClass(int $schoolId, int $classId): Collection
    {
        return LiveClass::query()
            ->forSchool($schoolId)
            ->with(['subject', 'teacher'])
            ->where('class_id', $classId)
            ->whereIn('status', ['scheduled', 'live'])
            ->where('scheduled_at', '>=', now()->subHours(2))
            ->orderBy('scheduled_at')
            ->get();
    }
}
