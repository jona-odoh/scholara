<?php

namespace App\Modules\Core\Filament\Pages;

use App\Modules\Core\Models\SchoolGroup;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\BranchService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class GroupReportPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string | UnitEnum | null $navigationGroup = 'Core';

    protected static ?string $navigationLabel = 'Group Report';

    protected static ?string $title = 'Multi-Branch Group Report';

    protected static ?string $slug = 'group-report';

    protected static ?int $navigationSort = 4;

    protected string $view = 'core::filament.group-report';

    public ?int $groupId = null;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        return SchoolGroup::query()->where('owner_id', $user->getKey())->exists();
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $query = SchoolGroup::query();

        if ($user !== null && ! $user->is_super_admin) {
            $query->where('owner_id', $user->getKey());
        }

        $this->groupId = $query->value('id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $groupsQuery = SchoolGroup::query()->orderBy('name');

        if ($user !== null && ! $user->is_super_admin) {
            $groupsQuery->where('owner_id', $user->getKey());
        }

        $groups = $groupsQuery->get();
        $report = null;

        if ($this->groupId) {
            $report = app(BranchService::class)->getGroupReport($this->groupId, $user);
        }

        return [
            'groups' => $groups,
            'report' => $report,
        ];
    }
}
