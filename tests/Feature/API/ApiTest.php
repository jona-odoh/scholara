<?php

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

it('authenticates via Sanctum, enforces 401/403 ownership and student fee-pay blocks, and throttles login', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);

    Role::findOrCreate('parent', 'web');
    Role::findOrCreate('student', 'web');

    $admin = User::factory()->forSchool($school)->create();
    $parent1 = User::factory()->forSchool($school)->create([
        'email' => 'parent1-api@scholara.test',
        'password' => Hash::make('password123'),
    ]);
    app(TenantContext::class)->runFor($school->id, fn () => $parent1->assignRole('parent'));

    $parent2 = User::factory()->forSchool($school)->create();
    app(TenantContext::class)->runFor($school->id, fn () => $parent2->assignRole('parent'));

    $studentUser = User::factory()->forSchool($school)->create([
        'email' => 'student-api@scholara.test',
        'password' => Hash::make('password123'),
    ]);
    app(TenantContext::class)->runFor($school->id, fn () => $studentUser->assignRole('student'));

    $child1 = Student::factory()->forSchool($school)->create([
        'parent_id' => $parent1->id,
        'user_id' => $studentUser->id,
        'created_by' => $admin->id,
    ]);
    ParentChild::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'parent_id' => $parent1->id,
        'student_id' => $child1->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $child2 = Student::factory()->forSchool($school)->create([
        'parent_id' => $parent2->id,
        'created_by' => $admin->id,
    ]);

    $year = AcademicYear::factory()->forSchool($school)->create(['is_current' => true]);
    $term = Term::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'First Term',
        'starts_at' => now()->subMonth()->toDateString(),
        'ends_at' => now()->addMonths(2)->toDateString(),
        'is_current' => true,
    ]);

    $invoice = Invoice::query()->forSchool($school->id)->create([
        'school_id' => $school->id,
        'student_id' => $child1->id,
        'term_id' => $term->id,
        'invoice_no' => 'INV-2026-API001',
        'total_kobo' => 5000000,
        'discount_kobo' => 0,
        'paid_kobo' => 0,
        'balance_kobo' => 5000000,
        'status' => 'unpaid',
        'due_date' => now()->addDays(14)->toDateString(),
        'created_by' => $admin->id,
    ]);

    // 1. Unauthenticated /api/v1/children returns 401
    $this->getJson('/api/v1/children')->assertUnauthorized();

    // 2. Login returns Sanctum token + role + children
    $loginRes = $this->postJson('/api/v1/login', [
        'email' => 'parent1-api@scholara.test',
        'password' => 'password123',
    ])->assertOk();

    $token = $loginRes->json('token');
    expect($token)->toBeString()->not->toBeEmpty()
        ->and($loginRes->json('role'))->toBe('parent')
        ->and($loginRes->json('children'))->toHaveCount(1);

    // 3. Parent1 can access own child, but gets 403 for Parent2's child
    $this->withToken($token)->getJson("/api/v1/children/{$child1->id}/fees")->assertOk();
    $this->withToken($token)->getJson("/api/v1/children/{$child2->id}/fees")->assertForbidden();

    // 4. Student cannot pay fees (403)
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $studentToken = $studentUser->createToken('student-app', ['student'])->plainTextToken;
    $this->withToken($studentToken)->postJson("/api/v1/fees/{$invoice->id}/pay")->assertForbidden();

    // 5. Login rate limit (5/min) triggers 429 on 6th attempt
    for ($i = 0; $i < 4; $i++) {
        $this->postJson('/api/v1/login', [
            'email' => 'wrong@scholara.test',
            'password' => 'bad',
        ]);
    }
    $this->postJson('/api/v1/login', [
        'email' => 'wrong@scholara.test',
        'password' => 'bad',
    ])->assertStatus(429);
});
