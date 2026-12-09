<?php

namespace App\Modules\Portal\Http\Middleware;

use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalUser
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('portal.login');
        }

        if (! $user->is_active || $user->school_id === null) {
            abort(403, 'Access restricted to active school parents and students.');
        }

        $schoolId = (int) $user->school_id;
        $this->tenantContext->setSchoolId($schoolId);

        $hasPortalRole = $this->tenantContext->runFor(
            $schoolId,
            fn (): bool => $user->hasAnyRole(['parent', 'student']),
        );

        abort_unless($hasPortalRole, 403, 'Access restricted to Parents and Students.');

        return $next($request);
    }
}
