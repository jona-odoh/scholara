<?php

namespace App\Modules\ELearning\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\ELearning\Models\Assignment;
use App\Modules\ELearning\Models\Lesson;
use App\Modules\ELearning\Models\Quiz;
use App\Modules\ELearning\Models\Submission;
use App\Modules\ELearning\Services\ELearningService;
use Illuminate\Database\Seeder;

class ELearningSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        $service = app(ELearningService::class);

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school, $service): void {
            $jss1A = SchoolClass::query()->forSchool($school)->where('name', 'JSS1')->where('arm', 'A')->first();
            $math = Subject::query()->forSchool($school)->where('code', 'MTH101')->first()
                ?? Subject::query()->forSchool($school)->first();
            $english = Subject::query()->forSchool($school)->where('code', 'ENG101')->first()
                ?? Subject::query()->forSchool($school)->skip(1)->first()
                ?? $math;
            $teacher = User::query()->forSchool($school)->where('email', 'like', 'teacher%@scholara.test')->first()
                ?? User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();

            if ($jss1A === null || $math === null || $teacher === null) {
                return;
            }

            // 1. 6 lessons for JSS1 A (2 video YouTube, 2 PDF, 2 text)
            if (Lesson::query()->forSchool($school)->count() < 6) {
                $lessons = [
                    ['subject' => $math, 'title' => 'Introduction to Fractions', 'type' => 'video', 'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'duration' => 15],
                    ['subject' => $english, 'title' => 'Parts of Speech Explained', 'type' => 'video', 'content_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'duration' => 12],
                    ['subject' => $math, 'title' => 'Algebraic Expressions Study Guide', 'type' => 'pdf', 'content_path' => 'elearning/lessons/algebra-guide.pdf', 'duration' => 25],
                    ['subject' => $english, 'title' => 'Comprehension Passages Pack', 'type' => 'pdf', 'content_path' => 'elearning/lessons/comprehension.pdf', 'duration' => 20],
                    ['subject' => $math, 'title' => 'Order of Operations (BODMAS)', 'type' => 'text', 'description' => 'BODMAS stands for Brackets, Orders, Division, Multiplication, Addition, and Subtraction.', 'duration' => 10],
                    ['subject' => $english, 'title' => 'Essay Writing Structure', 'type' => 'text', 'description' => 'Every great essay has an Introduction, Body Paragraphs with topic sentences, and a Conclusion.', 'duration' => 15],
                ];

                foreach ($lessons as $idx => $item) {
                    $service->createLesson([
                        'school_id' => $school->getKey(),
                        'subject_id' => $item['subject']->getKey(),
                        'class_id' => $jss1A->getKey(),
                        'teacher_id' => $teacher->getKey(),
                        'title' => $item['title'],
                        'description' => $item['description'] ?? "Lesson material for {$item['title']}.",
                        'type' => $item['type'],
                        'content_url' => $item['content_url'] ?? null,
                        'content_path' => $item['content_path'] ?? null,
                        'duration_minutes' => $item['duration'],
                        'is_published' => true,
                        'order' => $idx + 1,
                    ]);
                }
            }

            // 2. 3 assignments (1 due tomorrow, 1 overdue, 1 graded)
            if (Assignment::query()->forSchool($school)->count() < 3) {
                $a1 = $service->createAssignment([
                    'school_id' => $school->getKey(),
                    'class_id' => $jss1A->getKey(),
                    'subject_id' => $math->getKey(),
                    'teacher_id' => $teacher->getKey(),
                    'title' => 'Fractions Practice Worksheet',
                    'instructions' => 'Solve questions 1-10 on simplifying fractions and show all steps.',
                    'due_date' => now()->addDay(),
                    'max_score' => 20,
                    'is_published' => true,
                ]);

                $a2 = $service->createAssignment([
                    'school_id' => $school->getKey(),
                    'class_id' => $jss1A->getKey(),
                    'subject_id' => $english->getKey(),
                    'teacher_id' => $teacher->getKey(),
                    'title' => 'Descriptive Essay: My School',
                    'instructions' => 'Write a 300-word descriptive essay about your school.',
                    'due_date' => now()->subDays(2),
                    'max_score' => 30,
                    'is_published' => true,
                ]);

                $a3 = $service->createAssignment([
                    'school_id' => $school->getKey(),
                    'class_id' => $jss1A->getKey(),
                    'subject_id' => $math->getKey(),
                    'teacher_id' => $teacher->getKey(),
                    'title' => 'Whole Numbers Review',
                    'instructions' => 'Complete place value and rounding exercises.',
                    'due_date' => now()->subDays(5),
                    'max_score' => 25,
                    'is_published' => true,
                ]);

                // 5 submissions (2 graded, 1 pending/submitted, 1 late, 1 extra submitted)
                $students = Student::query()->forSchool($school)->where('class_id', $jss1A->getKey())->orderBy('id')->take(3)->get();
                if ($students->count() >= 2) {
                    $sub1 = Submission::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'assignment_id' => $a3->getKey(),
                        'student_id' => $students[0]->getKey(),
                        'text_answer' => 'Completed all whole number exercises.',
                        'submitted_at' => now()->subDays(6),
                        'status' => 'submitted',
                    ]);
                    $service->gradeSubmission($sub1->getKey(), 22, 'Great accuracy!', $teacher);

                    $sub2 = Submission::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'assignment_id' => $a3->getKey(),
                        'student_id' => $students[1]->getKey(),
                        'text_answer' => 'All rounding problems completed.',
                        'submitted_at' => now()->subDays(6),
                        'status' => 'submitted',
                    ]);
                    $service->gradeSubmission($sub2->getKey(), 19, 'Good work, watch rounding rules.', $teacher);

                    Submission::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'assignment_id' => $a1->getKey(),
                        'student_id' => $students[0]->getKey(),
                        'text_answer' => 'Pending teacher review.',
                        'submitted_at' => now(),
                        'status' => 'pending',
                    ]);

                    Submission::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'assignment_id' => $a2->getKey(),
                        'student_id' => $students[0]->getKey(),
                        'text_answer' => 'Late essay submission.',
                        'submitted_at' => now(),
                        'status' => 'late',
                    ]);

                    if ($students->count() >= 3) {
                        Submission::query()->forSchool($school)->create([
                            'school_id' => $school->getKey(),
                            'assignment_id' => $a1->getKey(),
                            'student_id' => $students[2]->getKey(),
                            'text_answer' => 'Submitted on time.',
                            'submitted_at' => now(),
                            'status' => 'submitted',
                        ]);
                    }
                }
            }

            // 3. 2 Quizzes: Math (10 MCQ) & English (5 MCQ)
            if (Quiz::query()->forSchool($school)->count() < 2) {
                $mathQuiz = $service->createQuiz([
                    'school_id' => $school->getKey(),
                    'title' => 'JSS1 Mathematics Mid-Term CBT',
                    'class_id' => $jss1A->getKey(),
                    'subject_id' => $math->getKey(),
                    'teacher_id' => $teacher->getKey(),
                    'duration_minutes' => 20,
                    'total_marks' => 10,
                    'pass_mark' => 5,
                    'is_published' => true,
                    'randomize_questions' => true,
                ]);

                for ($q = 1; $q <= 10; $q++) {
                    $service->addQuestion($mathQuiz->getKey(), [
                        'question_text' => "What is {$q} + {$q}?",
                        'type' => 'mcq',
                        'options' => [
                            'A' => (string) ($q * 2),
                            'B' => (string) ($q * 2 + 1),
                            'C' => (string) ($q * 2 + 2),
                            'D' => (string) ($q + 3),
                        ],
                        'correct_answer' => 'A',
                        'marks' => 1,
                        'order' => $q,
                    ]);
                }

                $engQuiz = $service->createQuiz([
                    'school_id' => $school->getKey(),
                    'title' => 'JSS1 English Grammar Quiz',
                    'class_id' => $jss1A->getKey(),
                    'subject_id' => $english->getKey(),
                    'teacher_id' => $teacher->getKey(),
                    'duration_minutes' => 15,
                    'total_marks' => 5,
                    'pass_mark' => 3,
                    'is_published' => true,
                    'randomize_questions' => false,
                ]);

                for ($q = 1; $q <= 5; $q++) {
                    $service->addQuestion($engQuiz->getKey(), [
                        'question_text' => "Grammar Question #{$q}: A noun is a naming word.",
                        'type' => 'true_false',
                        'correct_answer' => 'true',
                        'marks' => 1,
                        'order' => $q,
                    ]);
                }
            }
        });
    }
}
