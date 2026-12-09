<?php

use App\Modules\AI\Models\AiChatLog;
use App\Modules\AI\Models\AiInsight;
use App\Modules\AI\Models\AnalyticsSnapshot;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;

it('scopes AI insights, chat logs, and analytics snapshots strictly by school_id', function (): void {
    $schoolA = School::factory()->create(['name' => 'School A']);
    $schoolB = School::factory()->create(['name' => 'School B']);
    $userA = User::factory()->forSchool($schoolA)->create();

    app(TenantContext::class)->setSchoolId($schoolA->id);

    AiInsight::query()->forSchool($schoolA->id)->create([
        'school_id' => $schoolA->id,
        'type' => 'at_risk_student',
        'title' => 'AI Suggestion: School A Alert',
        'description' => 'Scoped to School A',
        'confidence_score' => 0.80,
        'severity' => 'high',
        'generated_at' => now(),
    ]);

    AiChatLog::query()->forSchool($schoolA->id)->create([
        'school_id' => $schoolA->id,
        'user_id' => $userA->id,
        'question' => 'How many students?',
        'answer' => '10 active students.',
        'created_at' => now(),
    ]);

    AnalyticsSnapshot::query()->forSchool($schoolA->id)->create([
        'school_id' => $schoolA->id,
        'date' => now()->toDateString(),
        'metric_key' => 'total_students',
        'metric_value' => 10,
    ]);

    // School B must see zero records from School A
    app(TenantContext::class)->setSchoolId($schoolB->id);

    expect(AiInsight::query()->count())->toBe(0)
        ->and(AiChatLog::query()->count())->toBe(0)
        ->and(AnalyticsSnapshot::query()->count())->toBe(0);

    // School A sees its own records
    app(TenantContext::class)->setSchoolId($schoolA->id);

    expect(AiInsight::query()->count())->toBe(1)
        ->and(AiChatLog::query()->count())->toBe(1)
        ->and(AnalyticsSnapshot::query()->count())->toBe(1);
});
