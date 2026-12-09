<?php

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Library\Services\LibraryService;
use Illuminate\Validation\ValidationException;

it('manages borrowing, copy limits, overdue blocking, and integer kobo fine calculation', function (): void {
    $school = School::factory()->create();
    app(TenantContext::class)->setSchoolId($school->id);
    $creator = User::factory()->forSchool($school)->create();

    $student1 = Student::factory()->forSchool($school)->create(['created_by' => $creator->id]);
    $student2 = Student::factory()->forSchool($school)->create(['created_by' => $creator->id]);

    $service = app(LibraryService::class);

    $book = $service->addBook([
        'school_id' => $school->id,
        'title' => 'Things Fall Apart',
        'author' => 'Chinua Achebe',
        'category' => 'Novel',
        'copies_total' => 1,
    ]);

    $book2 = $service->addBook([
        'school_id' => $school->id,
        'title' => 'Purple Hibiscus',
        'author' => 'Chimamanda Ngozi Adichie',
        'category' => 'Novel',
        'copies_total' => 2,
    ]);

    // Borrow decrements copies_available
    $loan = $service->borrowBook($book->id, $student1->id, now()->subDays(17));
    expect($book->refresh()->copies_available)->toBe(0)
        ->and($loan->status)->toBe('borrowed');

    // Borrowing when 0 copies throws
    expect(fn () => $service->borrowBook($book->id, $student2->id))
        ->toThrow(ValidationException::class);

    // Student with overdue loan cannot borrow another book (due_date was 3 days ago)
    expect(fn () => $service->borrowBook($book2->id, $student1->id))
        ->toThrow(ValidationException::class);

    // Returning overdue book calculates 3 days * 10000 kobo = 30000 kobo and restores copy
    $returned = $service->returnBook($loan->id, now());
    expect($returned->status)->toBe('returned')
        ->and($returned->fine_kobo)->toBe(30000)
        ->and($book->refresh()->copies_available)->toBe(1);

    // Marking fine paid updates flag
    $paid = $service->payFine($returned->id);
    expect($paid->fine_paid)->toBeTrue();
});
