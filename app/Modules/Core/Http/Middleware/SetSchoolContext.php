<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSchoolContext
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $schoolId = $this->resolveSchoolId($request);

        $this->tenantContext->setSchoolId($schoolId);

        return $next($request);
    }

    protected function resolveSchoolId(Request $request): ?int
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_super_admin && $user->school_id !== null) {
            return (int) $user->school_id;
        }

        $headerName = (string) config('scholara.tenancy.header', 'X-School-ID');
        if ($request->headers->has($headerName)) {
            $headerValue = $request->header($headerName);
            if (is_numeric($headerValue)) {
                return (int) $headerValue;
            }
        }

        $sessionKey = (string) config('scholara.tenancy.session_key', 'scholara.current_school_id');
        if ($request->hasSession() && $request->session()->has($sessionKey)) {
            $sessionValue = $request->session()->get($sessionKey);
            if (is_numeric($sessionValue)) {
                return (int) $sessionValue;
            }
        }

        return $user?->school_id !== null ? (int) $user->school_id : null;
    }
}
