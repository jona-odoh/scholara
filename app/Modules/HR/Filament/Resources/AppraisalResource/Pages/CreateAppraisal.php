<?php

namespace App\Modules\HR\Filament\Resources\AppraisalResource\Pages;

use App\Modules\Core\Models\User;
use App\Modules\HR\Filament\Resources\AppraisalResource;
use App\Modules\HR\Services\HRService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateAppraisal extends CreateRecord
{
    protected static string $resource = AppraisalResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $reviewer */
        $reviewer = Auth::user();

        return app(HRService::class)->createAppraisal((int) $data['user_id'], $reviewer, $data);
    }
}
