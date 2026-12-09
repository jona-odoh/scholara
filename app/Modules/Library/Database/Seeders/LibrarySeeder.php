<?php

namespace App\Modules\Library\Database\Seeders;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Models\BookLoan;
use App\Modules\Library\Services\LibraryService;
use Illuminate\Database\Seeder;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $service = app(LibraryService::class);

        $catalogue = [
            ['New General Mathematics for JSS 1', 'M.F. Macrae', '978-978-026-101-1', 'Textbook', 'Longman', 2022, 10, 'A-01'],
            ['New Oxford Secondary English Course', 'Ayo Banjo', '978-978-030-202-2', 'Textbook', 'University Press', 2021, 10, 'A-02'],
            ['New School Physics', 'M.W. Anyakoha', '978-978-175-303-3', 'Textbook', 'Africana First', 2020, 8, 'B-01'],
            ['New School Chemistry', 'Osei Yaw Ababio', '978-978-175-404-4', 'Textbook', 'Africana First', 2020, 8, 'B-02'],
            ['Modern Biology for Senior Secondary', 'S.T. Ramalingam', '978-978-175-505-5', 'Textbook', 'Africana First', 2021, 6, 'B-03'],
            ['Things Fall Apart', 'Chinua Achebe', '978-038-547-454-2', 'Novel', 'Heinemann', 1994, 12, 'C-01'],
            ['Purple Hibiscus', 'Chimamanda Ngozi Adichie', '978-000-718-988-5', 'Novel', 'Fourth Estate', 2004, 8, 'C-02'],
            ['The Lion and the Jewel', 'Wole Soyinka', '978-019-911-083-4', 'Novel', 'Oxford Press', 1963, 7, 'C-03'],
            ['Arrow of God', 'Chinua Achebe', '978-038-501-480-9', 'Novel', 'Heinemann', 1974, 6, 'C-04'],
            ['Oxford Advanced Learner Dictionary', 'A.S. Hornby', '978-019-479-848-8', 'Reference', 'Oxford Press', 2020, 5, 'D-01'],
            ['Concise Encyclopedia of Science', 'John Daintith', '978-019-956-144-5', 'Reference', 'Oxford Press', 2019, 4, 'D-02'],
            ['Atlas of Nigeria & West Africa', 'K.M. Barbour', '978-978-129-111-0', 'Reference', 'Macmillan', 2018, 5, 'D-03'],
            ['WAEC Mathematics Past Questions (2010-2025)', 'Lamlad Publications', '978-978-800-001-1', 'Past Questions', 'Lamlad', 2025, 15, 'E-01'],
            ['JAMB Use of English Past Questions', 'Myschool Press', '978-978-800-002-2', 'Past Questions', 'Myschool', 2025, 15, 'E-02'],
            ['NECO Basic Science Past Questions', 'ExamFocus', '978-978-800-003-3', 'Past Questions', 'University Press', 2024, 10, 'E-03'],
        ];

        $books = [];
        foreach ($catalogue as [$title, $author, $isbn, $category, $publisher, $year, $copies, $shelf]) {
            $book = Book::query()->forSchool($school->id)->where('title', $title)->first();
            if ($book === null) {
                $book = $service->addBook([
                    'school_id' => $school->id,
                    'title' => $title,
                    'author' => $author,
                    'isbn' => $isbn,
                    'category' => $category,
                    'publisher' => $publisher,
                    'year' => $year,
                    'copies_total' => $copies,
                    'shelf_location' => $shelf,
                ]);
            }
            $books[] = $book;
        }

        if (BookLoan::query()->forSchool($school->id)->exists()) {
            return;
        }

        $students = Student::query()->forSchool($school->id)->where('status', 'active')->orderBy('id')->limit(5)->get();
        if ($students->count() < 5) {
            return;
        }

        // 2 active loans
        $service->borrowBook($books[0]->id, $students[0]->id, now()->subDays(3));
        $service->borrowBook($books[1]->id, $students[1]->id, now()->subDays(5));

        // 2 overdue loans
        $overdue1 = $service->borrowBook($books[5]->id, $students[2]->id, now()->subDays(20));
        $overdue1->update(['status' => 'overdue']);

        $overdue2 = $service->borrowBook($books[6]->id, $students[3]->id, now()->subDays(18));
        $overdue2->update(['status' => 'overdue']);

        // 1 returned loan
        $returnedLoan = $service->borrowBook($books[12]->id, $students[4]->id, now()->subDays(10));
        $service->returnBook($returnedLoan->id, now()->subDays(2));
    }
}
