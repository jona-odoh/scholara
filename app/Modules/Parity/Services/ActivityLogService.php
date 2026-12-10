<?php

namespace App\Modules\Parity\Services;

use App\Modules\Parity\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        ?int $schoolId,
        string $action,
        string $module,
        string $description,
        array $properties = [],
        ?int $userId = null,
    ): ActivityLog {
        return ActivityLog::query()->withoutSchoolScope()->create([
            'school_id' => $schoolId,
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'properties' => $properties,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
