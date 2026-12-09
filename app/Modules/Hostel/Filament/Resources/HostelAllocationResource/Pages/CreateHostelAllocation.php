<?php

namespace App\Modules\Hostel\Filament\Resources\HostelAllocationResource\Pages;

use App\Modules\Hostel\Filament\Resources\HostelAllocationResource;
use App\Modules\Hostel\Services\HostelService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHostelAllocation extends CreateRecord
{
    protected static string $resource = HostelAllocationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HostelService::class)->allocateRoom(
            studentId: (int) $data['student_id'],
            roomId: (int) $data['hostel_room_id'],
            termId: (int) $data['term_id'],
            bedNo: $data['bed_no'] ?? null,
        );
    }
}
