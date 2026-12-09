<?php

namespace App\Modules\Transport\Filament\Resources\TransportSubscriptionResource\Pages;

use App\Modules\Transport\Filament\Resources\TransportSubscriptionResource;
use App\Modules\Transport\Services\TransportService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransportSubscription extends CreateRecord
{
    protected static string $resource = TransportSubscriptionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(TransportService::class)->subscribeStudent(
            studentId: (int) $data['student_id'],
            routeId: (int) $data['bus_route_id'],
            pickupPoint: (string) $data['pickup_point'],
            termId: (int) $data['term_id'],
        );
    }
}
