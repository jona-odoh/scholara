<?php

namespace App\Modules\Core\Filament\Resources\SchoolGroupResource\Pages;

use App\Modules\Core\Filament\Resources\SchoolGroupResource;
use App\Modules\Core\Services\BranchService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchoolGroup extends CreateRecord
{
    protected static string $resource = SchoolGroupResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(BranchService::class)->createSchoolGroup(
            ownerId: (int) $data['owner_id'],
            name: (string) $data['name'],
            plan: (string) ($data['subscription_plan'] ?? 'basic'),
            maxSchools: isset($data['max_schools']) ? (int) $data['max_schools'] : null,
            maxStudents: isset($data['max_students']) ? (int) $data['max_students'] : null,
        );
    }
}
