<?php

namespace App\Modules\Parity\Database\Seeders;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Academics\Models\Subject;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Parity\Models\ExamSchedule;
use App\Modules\Parity\Models\ExamSuggestion;
use App\Modules\Parity\Models\FrontendPage;
use App\Modules\Parity\Models\Gallery;
use App\Modules\Parity\Models\NewsletterSubscriber;
use App\Modules\Parity\Models\Section;
use App\Modules\Parity\Models\Slider;
use App\Modules\Parity\Services\LiveClassService;
use Illuminate\Database\Seeder;

class ParitySeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $jss1 = SchoolClass::query()->forSchool($school->id)->where('name', 'JSS1')->first()
            ?? SchoolClass::query()->forSchool($school->id)->first();
        $teacher = User::query()->forSchool($school->id)->first();
        $subject = Subject::query()->forSchool($school->id)->first();

        // 1. Sections A & B for JSS1 + assign students
        if ($jss1 !== null && ! Section::query()->forSchool($school->id)->exists()) {
            $secA = Section::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'class_id' => $jss1->id,
                'name' => 'A',
                'capacity' => 30,
                'teacher_id' => $teacher?->id,
            ]);
            $secB = Section::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'class_id' => $jss1->id,
                'name' => 'B',
                'capacity' => 30,
                'teacher_id' => $teacher?->id,
            ]);

            $students = Student::query()->forSchool($school->id)->where('class_id', $jss1->id)->get();
            foreach ($students->values() as $idx => $s) {
                $s->update(['section_id' => $idx % 2 === 0 ? $secA->id : $secB->id]);
            }

            if ($subject !== null && $teacher !== null) {
                ExamSuggestion::query()->forSchool($school->id)->create([
                    'school_id' => $school->id,
                    'subject_id' => $subject->id,
                    'class_id' => $jss1->id,
                    'section_id' => $secA->id,
                    'title' => 'First Term Revision Guide',
                    'content' => 'Focus on Chapters 1 through 5 and past questions.',
                    'created_by' => $teacher->id,
                ]);

                ExamSchedule::query()->forSchool($school->id)->create([
                    'school_id' => $school->id,
                    'class_id' => $jss1->id,
                    'subject_id' => $subject->id,
                    'date' => now()->addWeeks(2)->toDateString(),
                    'start_time' => '09:00:00',
                    'end_time' => '11:00:00',
                    'hall' => 'Hall A',
                    'seat_prefix' => 'JSS1',
                ]);

                app(LiveClassService::class)->createLiveClass([
                    'school_id' => $school->id,
                    'class_id' => $jss1->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'title' => 'Live Mathematics Revision Session',
                    'platform' => 'zoom',
                    'meeting_url' => 'https://zoom.us/j/98765432100',
                    'meeting_id' => '98765432100',
                    'scheduled_at' => now()->addDays(2),
                    'duration' => 60,
                ]);
            }
        }

        // 2. Gallery, Frontend Page, Slider, Newsletter
        if (! Gallery::query()->forSchool($school->id)->exists()) {
            Gallery::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'title' => 'Inter-House Sports Day 2026',
                'description' => 'Highlights from our annual inter-house sports competition.',
                'is_public' => true,
            ]);
        }

        if (! FrontendPage::query()->forSchool($school->id)->exists()) {
            FrontendPage::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'slug' => 'about-us',
                'title' => 'About Our School',
                'content' => '<p>Committed to academic excellence and holistic child development.</p>',
                'is_public' => true,
            ]);
        }

        if (! Slider::query()->forSchool($school->id)->exists()) {
            Slider::query()->forSchool($school->id)->create([
                'school_id' => $school->id,
                'title' => 'Admissions Open for 2026/2027',
                'image_path' => 'sliders/admissions-2026.jpg',
                'link' => '/admissions/apply',
                'order' => 1,
                'is_active' => true,
            ]);
        }

        NewsletterSubscriber::query()->forSchool($school->id)->firstOrCreate(
            ['school_id' => $school->id, 'email' => 'newsletter@scholara.test'],
            ['status' => 'active'],
        );
    }
}
