<?php

namespace App\Modules\SaaS\Database\Seeders;

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\SaaS\Models\Visitor;
use App\Modules\SaaS\Services\FrontOfficeService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class FrontOfficeSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('receptionist', 'web');

        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null || Visitor::query()->forSchool($school->id)->exists()) {
            return;
        }

        $staff = User::query()->forSchool($school->id)->first();
        $service = app(FrontOfficeService::class);

        for ($i = 1; $i <= 5; $i++) {
            $v = $service->checkInVisitor([
                'school_id' => $school->id,
                'visitor_name' => "Visitor {$i}",
                'phone' => "+234801111000{$i}",
                'purpose' => $i % 2 === 0 ? 'Fee Enquiry' : 'Admission Consultation',
                'whom_to_see' => $i % 2 === 0 ? 'Bursar' : 'Principal',
                'created_by' => $staff?->id,
            ]);
            if ($i <= 3) {
                $service->checkOutVisitor($v->id);
            }

            $service->logPhoneCall([
                'school_id' => $school->id,
                'caller_name' => "Caller {$i}",
                'phone' => "+234802222000{$i}",
                'type' => $i % 2 === 0 ? 'outgoing' : 'incoming',
                'duration_minutes' => $i * 2,
                'notes' => 'General school enquiry call',
                'logged_by' => $staff?->id,
            ]);

            $service->logPostal([
                'school_id' => $school->id,
                'type' => $i % 2 === 0 ? 'dispatch' : 'receive',
                'sender_receiver' => "Ministry of Education Office {$i}",
                'subject' => "Official Circular #{$i}",
                'tracking_no' => "TRK-2026-00{$i}",
            ]);
        }

        for ($c = 1; $c <= 3; $c++) {
            $comp = $service->createComplaint([
                'school_id' => $school->id,
                'complainant_name' => "Parent Complainant {$c}",
                'complainant_type' => 'parent',
                'subject' => "School Bus / Portal Enquiry #{$c}",
                'description' => 'Requesting follow-up from the administration.',
            ]);
            if ($c === 1) {
                $service->resolveComplaint($comp->id, 'Issue resolved and parent notified.');
            }
        }
    }
}
