<?php

namespace App\Modules\Transport\Services;

use App\Modules\Academics\Models\Term;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Services\FeeService;
use App\Modules\Transport\Models\BusRoute;
use App\Modules\Transport\Models\TransportSubscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected FeeService $feeService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoute(array $data): BusRoute
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());
        $pickupPoints = $this->normalizePickupPoints($data['pickup_points'] ?? []);

        if ($pickupPoints === []) {
            throw ValidationException::withMessages([
                'pickup_points' => ['At least one pickup point with name, time, and fee_kobo is required.'],
            ]);
        }

        return BusRoute::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'route_name' => trim((string) $data['route_name']),
            'pickup_points' => $pickupPoints,
            'driver_id' => $data['driver_id'] ?? null,
            'vehicle_plate' => $data['vehicle_plate'] ?? null,
            'capacity' => max(1, (int) ($data['capacity'] ?? 30)),
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Subscribe a student to a bus route for a term and generate a transport invoice in integer kobo.
     *
     * @throws ValidationException
     */
    public function subscribeStudent(
        int $studentId,
        int $routeId,
        string $pickupPoint,
        int $termId,
        bool $createInvoice = true,
    ): TransportSubscription {
        /** @var BusRoute $route */
        $route = BusRoute::query()->withoutSchoolScope()->findOrFail($routeId);
        $schoolId = (int) $route->school_id;

        if ($route->status !== 'active') {
            throw ValidationException::withMessages([
                'bus_route_id' => ['Selected bus route is not active.'],
            ]);
        }

        /** @var Student $student */
        $student = Student::query()->forSchool($schoolId)->findOrFail($studentId);
        Term::query()->forSchool($schoolId)->findOrFail($termId);

        $matchedPoint = collect($route->pickup_points ?? [])->first(
            fn (array $pt): bool => strcasecmp(trim((string) ($pt['name'] ?? '')), trim($pickupPoint)) === 0
        );

        if ($matchedPoint === null) {
            throw ValidationException::withMessages([
                'pickup_point' => ["Pickup point '{$pickupPoint}' does not exist on route '{$route->route_name}'."],
            ]);
        }

        $feeKobo = (int) ($matchedPoint['fee_kobo'] ?? 0);

        $existing = TransportSubscription::query()
            ->forSchool($schoolId)
            ->where('student_id', $student->getKey())
            ->where('term_id', $termId)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'student_id' => ['Student already has a transport subscription for this term.'],
            ]);
        }

        $activeCount = TransportSubscription::query()
            ->forSchool($schoolId)
            ->where('bus_route_id', $route->getKey())
            ->where('term_id', $termId)
            ->where('status', 'active')
            ->count();

        if ($activeCount >= $route->capacity) {
            throw ValidationException::withMessages([
                'bus_route_id' => ['This bus route has reached its seat capacity for the selected term.'],
            ]);
        }

        return DB::transaction(function () use ($schoolId, $student, $route, $matchedPoint, $feeKobo, $termId, $createInvoice): TransportSubscription {
            $subscription = TransportSubscription::query()->forSchool($schoolId)->create([
                'school_id' => $schoolId,
                'student_id' => $student->getKey(),
                'bus_route_id' => $route->getKey(),
                'pickup_point' => (string) $matchedPoint['name'],
                'fee_kobo' => $feeKobo,
                'term_id' => $termId,
                'status' => 'active',
            ]);

            if ($createInvoice && $feeKobo > 0) {
                $this->feeService->createInvoiceForTransport(
                    studentId: (int) $student->getKey(),
                    termId: $termId,
                    description: "Transport Fee — {$route->route_name} ({$matchedPoint['name']})",
                    feeKobo: $feeKobo,
                );
            }

            return $subscription->load(['student', 'busRoute', 'term']);
        });
    }

    public function cancelSubscription(int $subscriptionId): TransportSubscription
    {
        /** @var TransportSubscription $subscription */
        $subscription = TransportSubscription::query()->withoutSchoolScope()->findOrFail($subscriptionId);
        $subscription->update(['status' => 'cancelled']);

        return $subscription->refresh();
    }

    /**
     * Alias for subscribeStudent() matching Part 1 passenger allocation terminology.
     */
    public function assignPassenger(int $studentId, int $routeId, string $pickupPoint, int $termId): TransportSubscription
    {
        return $this->subscribeStudent($studentId, $routeId, $pickupPoint, $termId, createInvoice: true);
    }

    /**
     * @return Collection<int, TransportSubscription>
     */
    public function getStudentsOnRoute(int $routeId, ?int $termId = null): Collection
    {
        $route = BusRoute::query()->withoutSchoolScope()->findOrFail($routeId);

        return TransportSubscription::query()
            ->forSchool((int) $route->school_id)
            ->with(['student.schoolClass', 'term'])
            ->where('bus_route_id', $routeId)
            ->where('status', 'active')
            ->when($termId !== null, fn ($q) => $q->where('term_id', $termId))
            ->orderBy('pickup_point')
            ->get();
    }

    /**
     * @param  array<int, array<string, mixed>>  $points
     * @return list<array{name: string, time: string, fee_kobo: int}>
     */
    protected function normalizePickupPoints(array $points): array
    {
        $normalized = [];

        foreach ($points as $point) {
            $name = trim((string) ($point['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'time' => trim((string) ($point['time'] ?? '07:00')),
                'fee_kobo' => max(0, (int) ($point['fee_kobo'] ?? 0)),
            ];
        }

        return $normalized;
    }
}
