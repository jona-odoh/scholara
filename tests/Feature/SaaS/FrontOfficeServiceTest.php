<?php

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Services\FrontOfficeService;

it('manages visitor check-in/out and complaint resolution', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $receptionist = User::factory()->forSchool($school)->create();

    $service = app(FrontOfficeService::class);

    $visitor = $service->checkInVisitor([
        'school_id' => $school->id,
        'visitor_name' => 'Mr. Adewale',
        'phone' => '+2348012345678',
        'purpose' => 'Parent Meeting',
        'whom_to_see' => 'Principal',
        'created_by' => $receptionist->id,
    ]);

    expect($visitor->status)->toBe('checked_in')
        ->and($visitor->check_out)->toBeNull();

    $checkedOut = $service->checkOutVisitor($visitor->id);
    expect($checkedOut->status)->toBe('checked_out')
        ->and($checkedOut->check_out)->not->toBeNull();

    $complaint = $service->createComplaint([
        'school_id' => $school->id,
        'complainant_name' => 'Mrs. Bello',
        'complainant_type' => 'parent',
        'subject' => 'Bus Delay',
        'description' => 'Bus arrived 15 minutes late.',
    ]);

    $resolved = $service->resolveComplaint($complaint->id, 'Driver briefed and route adjusted.');
    expect($resolved->status)->toBe('resolved')
        ->and($resolved->resolution)->toBe('Driver briefed and route adjusted.');
});
