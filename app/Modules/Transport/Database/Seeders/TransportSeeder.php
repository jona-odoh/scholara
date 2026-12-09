<?php

namespace App\Modules\Transport\Database\Seeders;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\School;
use App\Modules\Transport\Models\BusRoute;
use App\Modules\Transport\Models\TransportSubscription;
use App\Modules\Transport\Services\TransportService;
use Illuminate\Database\Seeder;

class TransportSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'scholara-demo')->first() ?? School::query()->first();
        if ($school === null) {
            return;
        }

        $term = Term::query()->forSchool($school->id)->where('is_current', true)->first()
            ?? Term::query()->forSchool($school->id)->first();
        if ($term === null) {
            return;
        }

        $service = app(TransportService::class);

        $lekki = BusRoute::query()->forSchool($school->id)->where('route_name', 'Lekki Route')->first();
        if ($lekki === null) {
            $lekki = $service->createRoute([
                'school_id' => $school->id,
                'route_name' => 'Lekki Route',
                'vehicle_plate' => 'LND-401AA',
                'capacity' => 30,
                'status' => 'active',
                'pickup_points' => [
                    ['name' => 'Lekki Phase 1 Gate', 'time' => '06:30', 'fee_kobo' => 2500000],
                    ['name' => 'Chevron Roundabout', 'time' => '06:50', 'fee_kobo' => 3000000],
                    ['name' => 'Ajah Jubilee Bridge', 'time' => '07:10', 'fee_kobo' => 3500000],
                ],
            ]);
        }

        $ikeja = BusRoute::query()->forSchool($school->id)->where('route_name', 'Ikeja Route')->first();
        if ($ikeja === null) {
            $ikeja = $service->createRoute([
                'school_id' => $school->id,
                'route_name' => 'Ikeja Route',
                'vehicle_plate' => 'KJA-772BB',
                'capacity' => 28,
                'status' => 'active',
                'pickup_points' => [
                    ['name' => 'Allen Avenue', 'time' => '06:35', 'fee_kobo' => 2200000],
                    ['name' => 'Ikeja GRA', 'time' => '06:55', 'fee_kobo' => 2000000],
                    ['name' => 'Maryland Mall', 'time' => '07:15', 'fee_kobo' => 2400000],
                ],
            ]);
        }

        if (TransportSubscription::query()->forSchool($school->id)->exists()) {
            return;
        }

        $students = Student::query()->forSchool($school->id)->where('status', 'active')->orderBy('id')->limit(5)->get();
        $plan = [
            [$lekki->id, 'Lekki Phase 1 Gate'],
            [$lekki->id, 'Chevron Roundabout'],
            [$lekki->id, 'Ajah Jubilee Bridge'],
            [$ikeja->id, 'Allen Avenue'],
            [$ikeja->id, 'Ikeja GRA'],
        ];

        foreach ($students as $i => $student) {
            if (! isset($plan[$i])) {
                break;
            }
            [$routeId, $stop] = $plan[$i];
            $service->subscribeStudent($student->id, $routeId, $stop, $term->id, createInvoice: false);
        }
    }
}
