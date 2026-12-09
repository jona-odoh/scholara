<?php

namespace App\Modules\Communication\Database\Seeders;

use App\Modules\Admission\Models\Student;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Communication\Models\Meeting;
use App\Modules\Communication\Models\Message;
use App\Modules\Communication\Models\MessageTemplate;
use App\Modules\Communication\Models\SmsLog;
use App\Modules\Communication\Services\CommunicationService;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Seeder;

class CommunicationSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('code', 'SCH001')->first()
            ?? School::query()->first();

        if ($school === null) {
            return;
        }

        app(TenantContext::class)->runFor($school->getKey(), function () use ($school): void {
            $admin = User::query()->forSchool($school)->where('email', 'admin@scholara.test')->first();
            $teachers = User::query()->forSchool($school)->where('email', 'like', 'teacher%@scholara.test')->get();
            $parents = User::query()->forSchool($school)->where('email', 'like', 'parent%@scholara.test')->get();
            $students = Student::query()->forSchool($school)->take(5)->get();

            if ($admin === null) {
                return;
            }

            // 1. Seed 5 default message templates
            foreach (CommunicationService::DEFAULT_TEMPLATES as $key => $body) {
                MessageTemplate::query()->forSchool($school)->firstOrCreate(
                    [
                        'school_id' => $school->getKey(),
                        'key' => $key,
                        'channel' => 'sms',
                    ],
                    [
                        'subject' => str($key)->replace('_', ' ')->title()->toString(),
                        'body' => $body,
                        'is_active' => true,
                    ],
                );
            }

            // 2. Seed 3 announcements (Resumption, PTA Meeting, Exam Timetable)
            $announcements = [
                [
                    'title' => 'School Resumption Notice',
                    'body' => 'Welcome back! Academic activities for the term resume on Monday at 8:00 AM.',
                    'audience' => 'all',
                    'is_pinned' => true,
                ],
                [
                    'title' => 'PTA General Meeting',
                    'body' => 'All parents and guardians are invited to the termly PTA meeting in the main auditorium.',
                    'audience' => 'parents',
                    'is_pinned' => false,
                ],
                [
                    'title' => 'First Term Exam Timetable Released',
                    'body' => 'The terminal examination timetable has been published. Please prepare accordingly.',
                    'audience' => 'all',
                    'is_pinned' => false,
                ],
            ];

            foreach ($announcements as $item) {
                Announcement::query()->forSchool($school)->firstOrCreate(
                    [
                        'school_id' => $school->getKey(),
                        'title' => $item['title'],
                    ],
                    [
                        'author_id' => $admin->getKey(),
                        'body' => $item['body'],
                        'audience' => $item['audience'],
                        'is_pinned' => $item['is_pinned'],
                        'is_sms' => false,
                        'published_at' => now()->subDays(2),
                    ],
                );
            }

            // 3. Seed 10 messages
            if (Message::query()->forSchool($school)->count() < 10 && $parents->isNotEmpty() && $teachers->isNotEmpty()) {
                for ($i = 1; $i <= 10; $i++) {
                    $teacher = $teachers[($i - 1) % $teachers->count()];
                    $parent = $parents[($i - 1) % $parents->count()];

                    Message::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'sender_id' => $i % 2 === 0 ? $parent->getKey() : $teacher->getKey(),
                        'receiver_id' => $i % 2 === 0 ? $teacher->getKey() : $parent->getKey(),
                        'subject' => "Student Progress Update #{$i}",
                        'body' => "Hello, this is a follow-up communication regarding student progress and homework (#{$i}).",
                        'is_read' => $i <= 5,
                        'read_at' => $i <= 5 ? now()->subHours($i) : null,
                    ]);
                }
            }

            // 4. Seed 5 meetings
            if (Meeting::query()->forSchool($school)->count() < 5 && $parents->isNotEmpty() && $teachers->isNotEmpty()) {
                $statuses = ['scheduled', 'scheduled', 'completed', 'completed', 'cancelled'];
                for ($i = 0; $i < 5; $i++) {
                    Meeting::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'teacher_id' => $teachers[$i % $teachers->count()]->getKey(),
                        'parent_id' => $parents[$i % $parents->count()]->getKey(),
                        'student_id' => $students->isNotEmpty() ? $students[$i % $students->count()]->getKey() : null,
                        'scheduled_at' => now()->addDays($i + 1)->setTime(10 + $i, 0),
                        'duration_minutes' => 30,
                        'status' => $statuses[$i],
                        'notes' => 'Academic review and attendance discussion.',
                    ]);
                }
            }

            // 5. Seed 20 sms_logs (mix sent/failed)
            if (SmsLog::query()->forSchool($school)->count() < 20) {
                for ($i = 1; $i <= 20; $i++) {
                    $failed = $i % 5 === 0;
                    $parent = $parents->isNotEmpty() ? $parents[($i - 1) % $parents->count()] : null;

                    SmsLog::query()->forSchool($school)->create([
                        'school_id' => $school->getKey(),
                        'recipient_phone' => '+234803'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                        'recipient_user_id' => $parent?->getKey(),
                        'message' => "Scholara alert #{$i}: Please check your parent portal for updates.",
                        'channel' => $i % 4 === 0 ? 'email' : 'sms',
                        'provider' => $i % 4 === 0 ? 'mail' : 'termii',
                        'status' => $failed ? 'failed' : 'sent',
                        'provider_message_id' => $failed ? null : sprintf('TRM-SEED-%05d', $i),
                        'cost_kobo' => $failed ? 0 : 400,
                        'error' => $failed ? 'DND route rejected recipient number' : null,
                        'sent_by' => $admin->getKey(),
                    ]);
                }
            }
        });
    }
}
