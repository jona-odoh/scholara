<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\School;
use Spatie\Permission\PermissionRegistrar;

class TenantContext
{
    protected ?int $schoolId = null;

    public function setSchoolId(?int $schoolId): void
    {
        $this->schoolId = $schoolId;

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($schoolId);
        }
    }

    public function setSchool(?School $school): void
    {
        $this->setSchoolId($school?->getKey());
    }

    public function getSchoolId(): ?int
    {
        return $this->schoolId;
    }

    public function hasSchool(): bool
    {
        return $this->schoolId !== null;
    }

    public function clear(): void
    {
        $this->setSchoolId(null);
    }

    /**
     * Execute a callback within a temporary school context.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(?int $schoolId, callable $callback): mixed
    {
        $previous = $this->schoolId;
        $this->setSchoolId($schoolId);

        try {
            return $callback();
        } finally {
            $this->setSchoolId($previous);
        }
    }
}
