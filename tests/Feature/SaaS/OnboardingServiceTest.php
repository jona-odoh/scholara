<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Services\OnboardingService;
use App\Modules\SaaS\Services\SaaSService;
use App\Modules\SaaS\Services\SchoolStorageService;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

it('atomically onboards a school with folders and subscription, and rolls back cleanly on invalid input', function (): void {
    $saas = app(SaaSService::class);
    $trialPlan = $saas->createPlan([
        'name' => 'Trial',
        'slug' => 'trial-onboard-'.uniqid(),
        'price_kobo' => 0,
        'billing_cycle' => 'monthly',
        'duration_days' => 14,
        'max_students' => 100,
    ]);

    $onboarding = app(OnboardingService::class);

    // Invalid plan_id throws and creates ZERO school/user records
    $schoolsBefore = School::query()->count();
    $usersBefore = User::query()->withoutSchoolScope()->count();

    expect(fn () => $onboarding->registerSchool([
        'admin_name' => 'Fail Admin',
        'admin_email' => 'fail-onboard@scholara.test',
        'school_name' => 'Fail Academy',
        'school_slug' => 'fail-academy',
        'plan_id' => 999999,
    ]))->toThrow(ValidationException::class);

    expect(School::query()->count())->toBe($schoolsBefore)
        ->and(User::query()->withoutSchoolScope()->count())->toBe($usersBefore);

    // Valid registration creates school, admin, folders, and trialing subscription
    $slug = 'grace-onboard-'.uniqid();
    $result = $onboarding->registerSchool([
        'admin_name' => 'Mrs. Grace',
        'admin_email' => "grace-{$slug}@scholara.test",
        'admin_phone' => '+2348090009999',
        'admin_password' => 'secret123',
        'school_name' => 'Grace Onboard Academy',
        'school_slug' => $slug,
        'school_type' => 'secondary',
        'plan_id' => $trialPlan->id,
    ]);

    $storage = app(SchoolStorageService::class);
    expect($result['school']->slug)->toBe($slug)
        ->and($result['subscription']->status)->toBe('trialing')
        ->and(File::isDirectory($storage->getSchoolBasePath($result['school']->id)))->toBeTrue();

    File::deleteDirectory($storage->getSchoolBasePath($result['school']->id));
});
