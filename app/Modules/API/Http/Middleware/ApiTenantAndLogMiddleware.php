<?php

namespace App\Modules\API\Http\Middleware;

use App\Modules\API\Models\ApiLog;
use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTenantAndLogMiddleware
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        $user = $request->user();
        if ($user !== null && $user->school_id !== null) {
            $this->tenantContext->setSchoolId((int) $user->school_id);
        }

        /** @var Response $response */
        $response = $next($request);

        $userAfter = $request->user();
        $schoolId = $userAfter?->school_id ?? $this->tenantContext->getSchoolId();
        $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

        try {
            ApiLog::query()->withoutSchoolScope()->create([
                'school_id' => $schoolId !== null ? (int) $schoolId : null,
                'user_id' => $userAfter?->getKey(),
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => $elapsedMs,
                'ip' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never fail an API response due to audit log write failure
        }

        return $response;
    }
}
