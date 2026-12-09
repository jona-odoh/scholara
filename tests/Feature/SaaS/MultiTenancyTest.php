<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\SaaSInvoice;
use App\Modules\SaaS\Models\ScratchCard;
use App\Modules\SaaS\Models\Visitor;
use App\Modules\SaaS\Services\FrontOfficeService;
use App\Modules\SaaS\Services\SaaSService;
use App\Modules\SaaS\Services\ScratchCardService;

it('isolates saas_invoices, scratch cards, and front office visitors strictly by school_id', function (): void {
    $schoolA = School::factory()->create(['name' => 'SaaS School A']);
    $schoolB = School::factory()->create(['name' => 'SaaS School B']);
    $adminA = User::factory()->forSchool($schoolA)->create();

    $saas = app(SaaSService::class);
    $plan = $saas->createPlan([
        'name' => 'Basic MT',
        'slug' => 'basic-mt-'.uniqid(),
        'price_kobo' => 1500000,
        'billing_cycle' => 'monthly',
        'duration_days' => 30,
        'max_students' => 100,
    ]);

    app(TenantContext::class)->setSchoolId($schoolA->id);

    $saas->subscribeSchool($schoolA->id, $plan->id);
    app(ScratchCardService::class)->generateBatch($schoolA->id, 5, 200000, $adminA->id);
    app(FrontOfficeService::class)->checkInVisitor([
        'school_id' => $schoolA->id,
        'visitor_name' => 'School A Guest',
        'phone' => '+2348011112222',
        'purpose' => 'Meeting',
        'whom_to_see' => 'Admin',
        'created_by' => $adminA->id,
    ]);

    // School B must see ZERO records from School A
    app(TenantContext::class)->setSchoolId($schoolB->id);

    expect(SaaSInvoice::query()->count())->toBe(0)
        ->and(ScratchCard::query()->count())->toBe(0)
        ->and(Visitor::query()->count())->toBe(0);

    // School A sees its own records
    app(TenantContext::class)->setSchoolId($schoolA->id);

    expect(SaaSInvoice::query()->count())->toBe(1)
        ->and(ScratchCard::query()->count())->toBe(5)
        ->and(Visitor::query()->count())->toBe(1);
});
