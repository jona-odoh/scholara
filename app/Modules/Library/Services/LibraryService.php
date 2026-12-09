<?php

namespace App\Modules\Library\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Models\BookLoan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    /** ₦100 per overdue day stored as integer kobo. */
    public const DAILY_FINE_KOBO = 10000;

    public const LOAN_DURATION_DAYS = 14;

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function addBook(array $data): Book
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $copiesTotal = max(1, (int) ($data['copies_total'] ?? 1));
        $copiesAvailable = isset($data['copies_available'])
            ? min($copiesTotal, max(0, (int) $data['copies_available']))
            : $copiesTotal;

        return Book::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'title' => trim((string) $data['title']),
            'author' => trim((string) $data['author']),
            'isbn' => $data['isbn'] ?? null,
            'category' => $data['category'] ?? 'Textbook',
            'publisher' => $data['publisher'] ?? null,
            'year' => isset($data['year']) ? (int) $data['year'] : null,
            'copies_total' => $copiesTotal,
            'copies_available' => $copiesAvailable,
            'shelf_location' => $data['shelf_location'] ?? null,
            'cover_image' => $data['cover_image'] ?? null,
        ]);
    }

    /**
     * Borrow a book for a student. Validates availability and checks for overdue loans.
     *
     * @throws ValidationException
     */
    public function borrowBook(int $bookId, int $studentId, ?CarbonInterface $borrowedAt = null): BookLoan
    {
        /** @var Book $book */
        $book = Book::query()->withoutSchoolScope()->findOrFail($bookId);
        $schoolId = (int) $book->school_id;

        /** @var Student $student */
        $student = Student::query()->forSchool($schoolId)->findOrFail($studentId);

        if ($book->copies_available <= 0) {
            throw ValidationException::withMessages([
                'book_id' => ['No copies of this book are currently available for borrowing.'],
            ]);
        }

        $hasOverdue = BookLoan::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->where(function ($query): void {
                $query->where('status', 'overdue')
                    ->orWhere(function ($q): void {
                        $q->where('status', 'borrowed')
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->exists();

        if ($hasOverdue) {
            throw ValidationException::withMessages([
                'student_id' => ['Student has an overdue book loan and cannot borrow until it is returned.'],
            ]);
        }

        return DB::transaction(function () use ($book, $student, $schoolId, $borrowedAt): BookLoan {
            $lockedBook = Book::query()->forSchool($schoolId)->lockForUpdate()->findOrFail($book->getKey());

            if ($lockedBook->copies_available <= 0) {
                throw ValidationException::withMessages([
                    'book_id' => ['No copies of this book are currently available for borrowing.'],
                ]);
            }

            $lockedBook->decrement('copies_available');

            $borrowTime = $borrowedAt ?? now();

            return BookLoan::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'book_id' => $lockedBook->getKey(),
                'student_id' => $student->getKey(),
                'borrowed_at' => $borrowTime,
                'due_date' => $borrowTime->copy()->addDays(self::LOAN_DURATION_DAYS)->toDateString(),
                'status' => 'borrowed',
                'fine_kobo' => 0,
                'fine_paid' => false,
            ]);
        });
    }

    /**
     * Return a borrowed book, increment copies_available, and compute overdue fine in integer kobo.
     *
     * @throws ValidationException
     */
    public function returnBook(int $loanId, ?CarbonInterface $returnedAt = null): BookLoan
    {
        /** @var BookLoan $loan */
        $loan = BookLoan::query()->withoutSchoolScope()->findOrFail($loanId);
        $schoolId = (int) $loan->school_id;

        if ($loan->status === 'returned') {
            throw ValidationException::withMessages([
                'loan_id' => ['This book loan has already been returned.'],
            ]);
        }

        return DB::transaction(function () use ($loan, $schoolId, $returnedAt): BookLoan {
            $returnTime = $returnedAt ?? now();
            $dueDate = $loan->due_date->copy()->startOfDay();
            $returnDay = $returnTime->copy()->startOfDay();

            $daysOverdue = $returnDay->greaterThan($dueDate)
                ? (int) $dueDate->diffInDays($returnDay)
                : 0;

            $fineKobo = $daysOverdue * self::DAILY_FINE_KOBO;

            $loan->update([
                'returned_at' => $returnTime,
                'status' => 'returned',
                'fine_kobo' => $fineKobo,
            ]);

            $book = Book::query()->forSchool($schoolId)->lockForUpdate()->find($loan->book_id);
            if ($book !== null && $book->copies_available < $book->copies_total) {
                $book->increment('copies_available');
            }

            return $loan->refresh();
        });
    }

    public function markLost(int $loanId): BookLoan
    {
        /** @var BookLoan $loan */
        $loan = BookLoan::query()->withoutSchoolScope()->findOrFail($loanId);
        $loan->update(['status' => 'lost']);

        return $loan->refresh();
    }

    public function payFine(int $loanId): BookLoan
    {
        /** @var BookLoan $loan */
        $loan = BookLoan::query()->withoutSchoolScope()->findOrFail($loanId);
        $loan->update(['fine_paid' => true]);

        return $loan->refresh();
    }

    /**
     * @return Collection<int, BookLoan>
     */
    public function getOverdueLoans(?int $schoolId = null): Collection
    {
        $resolvedSchoolId = $schoolId ?? (int) $this->tenantContext->getSchoolId();

        return BookLoan::query()
            ->forSchool($resolvedSchoolId)
            ->with(['book', 'student'])
            ->whereIn('status', ['borrowed', 'overdue'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get();
    }

    /**
     * @return Collection<int, Book>
     */
    public function searchBooks(?string $query = null, ?string $category = null, ?int $schoolId = null): Collection
    {
        $resolvedSchoolId = $schoolId ?? (int) $this->tenantContext->getSchoolId();

        return Book::query()
            ->forSchool($resolvedSchoolId)
            ->when($query !== null && trim($query) !== '', function ($q) use ($query): void {
                $term = '%'.trim($query).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('author', 'like', $term)
                        ->orWhere('isbn', 'like', $term);
                });
            })
            ->when($category !== null && trim($category) !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, BookLoan>
     */
    public function getStudentLoans(int $studentId, ?int $schoolId = null): Collection
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);
        $resolvedSchoolId = $schoolId ?? (int) $student->school_id;

        return BookLoan::query()
            ->forSchool($resolvedSchoolId)
            ->with('book')
            ->where('student_id', $studentId)
            ->latest('borrowed_at')
            ->get();
    }
}
