<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Models\School;
use App\Modules\Core\Scopes\SchoolScope;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('school_id') === null) {
                $schoolId = app(TenantContext::class)->getSchoolId();

                if ($schoolId !== null) {
                    $model->setAttribute('school_id', $schoolId);
                }
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * Query records for a specific school, bypassing the active global scope.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForSchool(Builder $query, int|School $school): Builder
    {
        $schoolId = $school instanceof School ? $school->getKey() : $school;

        return $query->withoutGlobalScope(SchoolScope::class)
            ->where($this->qualifyColumn('school_id'), $schoolId);
    }

    /**
     * Bypass the tenant school scope (intended for platform super-admins).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutSchoolScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(SchoolScope::class);
    }
}
