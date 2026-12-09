<?php

namespace App\Modules\Attendance\Filament\Resources\LeaveResource\Pages;

use App\Modules\Attendance\Filament\Resources\LeaveResource;
use App\Modules\Attendance\Services\AttendanceService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLeave extends CreateRecord
{
    protected static string $resource = LeaveResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AttendanceService::class)->requestLeave(
            userId: (int) $data['user_id'],
            type: (string) $data['type'],
            startDate: (string) $data['start_date'],
            endDate: (string) $data['end_date'],
            reason: (string) $data['reason'],
        );
    }
}
