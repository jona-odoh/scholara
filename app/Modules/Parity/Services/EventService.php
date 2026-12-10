<?php

namespace App\Modules\Parity\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Parity\Models\SchoolEvent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class EventService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEvent(array $data): SchoolEvent
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return SchoolEvent::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'location' => $data['location'] ?? null,
            'audience' => $data['audience'] ?? 'all',
            'created_by' => $data['created_by'] ?? Auth::id(),
        ]);
    }

    /**
     * @return Collection<int, SchoolEvent>
     */
    public function upcoming(int $schoolId, int $limit = 10): Collection
    {
        return SchoolEvent::query()
            ->forSchool($schoolId)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }
}
