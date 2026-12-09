<?php

namespace App\Modules\SaaS\Database\Seeders;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Models\ScratchCard;
use App\Modules\SaaS\Services\ScratchCardService;
use Illuminate\Database\Seeder;

class ScratchCardSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null || ScratchCard::query()->forSchool($school->id)->exists()) {
            return;
        }

        $admin = User::query()->forSchool($school->id)->first();
        $student = Student::query()->forSchool($school->id)->first();
        $service = app(ScratchCardService::class);

        $batch = $service->generateBatch($school->id, 100, 200000, $admin?->id);
        $cards = ScratchCard::query()->forSchool($school->id)->where('batch_no', $batch->batch_no)->orderBy('id')->get();

        // 50 unused, 30 active, 20 depleted
        foreach ($cards->slice(50, 30) as $card) {
            $card->update(['status' => 'active', 'used_by_student_id' => $student?->id, 'used_at' => now()]);
        }
        foreach ($cards->slice(80, 20) as $card) {
            $card->update(['status' => 'depleted', 'used_by_student_id' => $student?->id, 'used_at' => now()]);
        }
    }
}
