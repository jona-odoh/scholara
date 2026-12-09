<?php

use App\Modules\AI\Filament\Pages\AiChatPage;
use App\Modules\AI\Models\AiInsight;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

it('blocks teachers from viewing other schools AI insights and blocks parents from admin AI chat', function (): void {
    $schoolA = School::factory()->create(['name' => 'School A']);
    $schoolB = School::factory()->create(['name' => 'School B']);

    Role::findOrCreate('teacher', 'web');
    Role::findOrCreate('parent', 'web');
    Role::findOrCreate('admin', 'web');

    $teacherA = User::factory()->forSchool($schoolA)->create();
    app(TenantContext::class)->runFor($schoolA->id, fn () => $teacherA->assignRole('teacher'));

    $parentA = User::factory()->forSchool($schoolA)->create();
    app(TenantContext::class)->runFor($schoolA->id, fn () => $parentA->assignRole('parent'));

    $adminA = User::factory()->forSchool($schoolA)->create();
    app(TenantContext::class)->runFor($schoolA->id, fn () => $adminA->assignRole('admin'));

    $insightB = AiInsight::query()->forSchool($schoolB->id)->create([
        'school_id' => $schoolB->id,
        'type' => 'at_risk_student',
        'title' => 'AI Suggestion: School B Alert',
        'description' => 'Private to School B',
        'confidence_score' => 0.85,
        'severity' => 'high',
        'generated_at' => now(),
    ]);

    // Teacher from School A cannot view School B insight
    app(TenantContext::class)->setSchoolId($schoolA->id);
    expect(Gate::forUser($teacherA)->allows('view', $insightB))->toBeFalse();

    // Parent cannot access Admin AI Chat page
    $this->actingAs($parentA);
    app(TenantContext::class)->setSchoolId($schoolA->id);
    expect(AiChatPage::canAccess())->toBeFalse();

    // Admin can access Admin AI Chat page
    $this->actingAs($adminA);
    app(TenantContext::class)->setSchoolId($schoolA->id);
    expect(AiChatPage::canAccess())->toBeTrue();
});
