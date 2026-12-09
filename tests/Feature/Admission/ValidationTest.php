<?php

use App\Modules\Core\Models\School;

it('rejects invalid Nigerian phone numbers and invalid emails on public application form', function (): void {
    $school = School::factory()->create();

    $response = $this->post(route('admission.store'), [
        'school_id' => $school->id,
        'first_name' => 'Chuka',
        'last_name' => 'Eze',
        'gender' => 'male',
        'dob' => '2013-02-15',
        'class_applying_for' => 'JSS1',
        'guardian_name' => 'Ngozi Eze',
        'guardian_phone' => '12345',
        'guardian_email' => 'not-an-email',
        'guardian_relationship' => 'mother',
        'address' => '15 Victoria Island, Lagos',
    ]);

    $response->assertSessionHasErrors(['guardian_phone', 'guardian_email']);
});

it('rejects invalid payloads on the public API endpoint /api/v1/admissions/apply', function (): void {
    $school = School::factory()->create();

    $this->postJson('/api/v1/admissions/apply', [
        'school_id' => $school->id,
        'first_name' => 'Chuka',
        'last_name' => 'Eze',
        'gender' => 'male',
        'dob' => now()->addDay()->toDateString(),
        'class_applying_for' => 'JSS1',
        'guardian_name' => 'Ngozi Eze',
        'guardian_phone' => '+1-555-0000',
        'guardian_email' => 'bad-email',
        'address' => 'Lagos',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['dob', 'guardian_phone', 'guardian_email']);
});

it('accepts a valid application via /api/v1/admissions/apply and verifies status lookup', function (): void {
    $school = School::factory()->create();

    $response = $this->postJson('/api/v1/admissions/apply', [
        'school_id' => $school->id,
        'first_name' => 'Zainab',
        'last_name' => 'Musa',
        'gender' => 'female',
        'dob' => '2014-06-20',
        'class_applying_for' => 'Grade 5',
        'guardian_name' => 'Ibrahim Musa',
        'guardian_phone' => '+2348031234567',
        'guardian_email' => 'ibrahim@musa.test',
        'guardian_relationship' => 'father',
        'address' => '44 Maitama District, Abuja',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $appId = $response->json('data.id');
    $ref = $response->json('data.reference_code');

    $this->getJson("/admissions/status/{$appId}?phone=%2B2348031234567&ref={$ref}")
        ->assertSuccessful()
        ->assertJsonPath('status', 'pending');

    $this->getJson("/admissions/status/{$appId}?phone=08000000000&ref=WRONG")
        ->assertForbidden();
});
