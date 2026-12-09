<?php

namespace App\Modules\Attendance\Filament\Resources\AttendanceResource\Pages;

use App\Modules\Attendance\Filament\Resources\AttendanceResource;
use App\Modules\Attendance\Services\AttendanceService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAttendance extends CreateRecord
{
    protected static string $resource = AttendanceResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(AttendanceService::class)->markSingle(
            studentId: (int) $data['student_id'],
            date: (string) $data['date'],
            status: (string) $data['status'],
            notes: $data['notes'] ?? null,
        );
    }
}
